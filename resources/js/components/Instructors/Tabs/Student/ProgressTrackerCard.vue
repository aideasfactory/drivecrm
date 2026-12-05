<script setup lang="ts">
import axios from 'axios'
import { Gauge, Loader2, Pencil, Save } from 'lucide-vue-next'
import { ref, computed, onMounted } from 'vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Separator } from '@/components/ui/separator'
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet'
import { Skeleton } from '@/components/ui/skeleton'
import { toast } from '@/components/ui/sonner'

interface ProgressSubcategory {
    id: number
    name: string
    sort_order: number
    score: number | null
    archived: boolean
}

interface ProgressCategory {
    id: number
    name: string
    sort_order: number
    subcategories: ProgressSubcategory[]
}

interface ProgressResponse {
    data: ProgressCategory[]
    score_labels: Record<string, string>
}

interface Props {
    studentId: number
}

const props = defineProps<Props>()

const MAX_SCORE = 5
const scoreOptions = [1, 2, 3, 4, 5]

const categories = ref<ProgressCategory[]>([])
const scoreLabels = ref<Record<string, string>>({})
const isLoading = ref(true)

const isSheetOpen = ref(false)
const isSaving = ref(false)
const draftScores = ref<Record<number, number | null>>({})

const scoreLabel = (score: number | null): string => {
    if (score === null) {
        return 'Not scored'
    }

    return scoreLabels.value[String(score)] ?? `Score ${score}`
}

const activeSubcategories = (category: ProgressCategory): ProgressSubcategory[] =>
    category.subcategories.filter((sub) => !sub.archived)

const percentage = (subcategories: ProgressSubcategory[]): number => {
    if (subcategories.length === 0) {
        return 0
    }

    const total = subcategories.reduce((sum, sub) => sum + (sub.score ?? 0), 0)

    return Math.round((total / (subcategories.length * MAX_SCORE)) * 100)
}

const overallPercentage = computed(() =>
    percentage(categories.value.flatMap((category) => activeSubcategories(category))),
)

const editableCategories = computed(() =>
    categories.value.filter((category) => activeSubcategories(category).length > 0),
)

const changedScores = computed(() =>
    categories.value
        .flatMap((category) => activeSubcategories(category))
        .filter((sub) => {
            const draft = draftScores.value[sub.id]

            return draft !== null && draft !== undefined && draft !== sub.score
        })
        .map((sub) => ({
            progress_subcategory_id: sub.id,
            score: draftScores.value[sub.id] as number,
        })),
)

const applyResponse = (response: ProgressResponse) => {
    categories.value = response.data ?? []
    scoreLabels.value = response.score_labels ?? {}
}

const loadProgress = async () => {
    isLoading.value = true
    try {
        const { data } = await axios.get<ProgressResponse>(`/students/${props.studentId}/progress`)
        applyResponse(data)
    } catch (error: any) {
        toast.error(error.response?.data?.message || 'Failed to load progress tracker')
    } finally {
        isLoading.value = false
    }
}

const openSheet = () => {
    draftScores.value = Object.fromEntries(
        categories.value
            .flatMap((category) => activeSubcategories(category))
            .map((sub) => [sub.id, sub.score]),
    )
    isSheetOpen.value = true
}

const setDraftScore = (subcategoryId: number, score: number) => {
    draftScores.value[subcategoryId] = score
}

const handleSave = async () => {
    if (changedScores.value.length === 0) {
        isSheetOpen.value = false
        return
    }

    isSaving.value = true
    try {
        const { data } = await axios.post<ProgressResponse>(`/students/${props.studentId}/progress`, {
            scores: changedScores.value,
        })
        applyResponse(data)
        toast.success('Progress tracker updated')
        isSheetOpen.value = false
    } catch (error: any) {
        toast.error(error.response?.data?.message || 'Failed to update progress tracker')
    } finally {
        isSaving.value = false
    }
}

onMounted(() => {
    loadProgress()
})
</script>

<template>
    <Card>
        <CardHeader class="flex flex-row items-start justify-between gap-4 space-y-0">
            <div class="flex flex-col gap-1.5">
                <CardTitle class="flex items-center gap-2">
                    <Gauge class="h-5 w-5" />
                    Progress Tracker
                </CardTitle>
                <CardDescription>
                    Skills scored 1–5. Changes here show in the mobile app and vice versa.
                </CardDescription>
            </div>
            <div v-if="!isLoading && editableCategories.length > 0" class="flex items-center gap-3">
                <Badge variant="secondary">{{ overallPercentage }}% overall</Badge>
                <Button variant="outline" class="cursor-pointer" @click="openSheet">
                    <Pencil class="mr-2 h-4 w-4" />
                    Update Progress
                </Button>
            </div>
        </CardHeader>

        <CardContent>
            <!-- Loading -->
            <div v-if="isLoading" class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                <div v-for="n in 3" :key="n" class="space-y-3">
                    <Skeleton class="h-5 w-32" />
                    <Skeleton class="h-2 w-full" />
                    <Skeleton v-for="m in 4" :key="m" class="h-6 w-full" />
                </div>
            </div>

            <!-- Empty -->
            <p v-else-if="categories.length === 0" class="text-sm text-muted-foreground">
                No progress tracker available yet. The pupil needs an assigned instructor with at least one
                progress category.
            </p>

            <!-- Content -->
            <div v-else class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                <div v-for="category in categories" :key="category.id" class="space-y-3">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-sm font-bold uppercase tracking-wider text-muted-foreground">
                                {{ category.name }}
                            </h4>
                            <span class="text-xs text-muted-foreground">
                                {{ percentage(activeSubcategories(category)) }}%
                            </span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-primary transition-all"
                                :style="{ width: `${percentage(activeSubcategories(category))}%` }"
                            />
                        </div>
                    </div>

                    <ul class="space-y-2">
                        <li
                            v-for="sub in category.subcategories"
                            :key="sub.id"
                            class="flex items-center justify-between gap-3 text-sm"
                            :class="{ 'opacity-60': sub.archived }"
                        >
                            <span class="flex items-center gap-2">
                                {{ sub.name }}
                                <Badge v-if="sub.archived" variant="outline" class="text-xs">Archived</Badge>
                            </span>
                            <span class="flex shrink-0 items-center gap-2">
                                <span class="text-xs text-muted-foreground">{{ scoreLabel(sub.score) }}</span>
                                <span class="flex gap-0.5" :title="scoreLabel(sub.score)">
                                    <span
                                        v-for="n in MAX_SCORE"
                                        :key="n"
                                        class="h-2 w-2 rounded-full"
                                        :class="sub.score !== null && n <= sub.score ? 'bg-primary' : 'bg-muted'"
                                    />
                                </span>
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </CardContent>

        <!-- Update Progress Sheet -->
        <Sheet v-model:open="isSheetOpen">
            <SheetContent side="right" class="overflow-y-auto sm:max-w-xl">
                <SheetHeader>
                    <SheetTitle class="flex items-center gap-2">
                        <Gauge class="h-5 w-5" />
                        Update Progress
                    </SheetTitle>
                    <SheetDescription>
                        Pick a score for each skill, then save. Only changed skills are saved.
                    </SheetDescription>
                </SheetHeader>

                <form @submit.prevent="handleSave" class="mt-6 space-y-6 px-6 py-4">
                    <!-- Score key -->
                    <div class="flex flex-wrap gap-2">
                        <Badge v-for="score in scoreOptions" :key="score" variant="secondary" class="text-xs">
                            {{ score }} – {{ scoreLabel(score) }}
                        </Badge>
                    </div>

                    <template v-for="(category, index) in editableCategories" :key="category.id">
                        <Separator v-if="index > 0" />
                        <div class="space-y-4">
                            <h3 class="text-sm font-bold uppercase tracking-wider text-muted-foreground">
                                {{ category.name }}
                            </h3>
                            <div
                                v-for="sub in activeSubcategories(category)"
                                :key="sub.id"
                                class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex flex-col">
                                    <span class="text-sm font-medium">{{ sub.name }}</span>
                                    <span class="text-xs text-muted-foreground">
                                        {{ scoreLabel(draftScores[sub.id] ?? null) }}
                                    </span>
                                </div>
                                <div class="flex shrink-0 gap-1">
                                    <Button
                                        v-for="score in scoreOptions"
                                        :key="score"
                                        type="button"
                                        size="sm"
                                        class="w-9 cursor-pointer"
                                        :variant="draftScores[sub.id] === score ? 'default' : 'outline'"
                                        :title="scoreLabel(score)"
                                        :aria-label="`${sub.name}: ${scoreLabel(score)}`"
                                        :aria-pressed="draftScores[sub.id] === score"
                                        :disabled="isSaving"
                                        @click="setDraftScore(sub.id, score)"
                                    >
                                        {{ score }}
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <div class="flex justify-end gap-3 pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="isSaving"
                            @click="isSheetOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="isSaving || changedScores.length === 0"
                            class="min-w-[140px]"
                        >
                            <Loader2 v-if="isSaving" class="mr-2 h-4 w-4 animate-spin" />
                            <Save v-else class="mr-2 h-4 w-4" />
                            Save Changes
                        </Button>
                    </div>
                </form>
            </SheetContent>
        </Sheet>
    </Card>
</template>
