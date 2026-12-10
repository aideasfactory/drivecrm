<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRightLeft,
    Bell,
    BookOpen,
    CalendarX,
    CalendarCheck,
    DatabaseZap,
    Mail,
    FileText,
    Gift,
    GitMerge,
    GraduationCap,
    Inbox,
    LayoutGrid,
    MessageSquare,
    Package,
    Percent,
    Plug,
    Settings,
    ShieldCheck,
    TrafficCone,
    UserCog,
    Users,
    UsersRound,
    Workflow,
} from 'lucide-vue-next';
import { computed } from 'vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useRole } from '@/composables/useRole';
import { dashboard } from '@/routes';
import { index as instructorMergesIndex } from '@/routes/instructor-merges';
import { index as integrationsIndex } from '@/routes/integrations';
import { index as instructorsIndex } from '@/routes/instructors';
import { edit as profileEdit } from '@/routes/profile';
import { index as discountCodesIndex } from '@/routes/discount-codes';
import { index as giftVouchersIndex } from '@/routes/gift-vouchers';
import { index as packagesIndex } from '@/routes/packages';
import { index as lessonsBookedIndex } from '@/routes/lessons-booked';
import { index as lessonDeletionRequestsIndex } from '@/routes/lesson-deletion-requests';
import { index as pupilsIndex } from '@/routes/pupils';
import { index as reportsIndex } from '@/routes/reports';
import { index as pushNotificationsIndex } from '@/routes/push-notifications';
import { index as emailTemplatesIndex } from '@/routes/email-templates';
import { index as workflowsIndex } from '@/routes/workflows';
import { index as hazardPerceptionIndex } from '@/routes/hazard-perception';
import { index as importsIndex } from '@/routes/imports';
import { index as resourcesIndex } from '@/routes/resources';
import { index as studentTransfersIndex } from '@/routes/student-transfers';
import { index as supportMessagesIndex } from '@/routes/support-messages';
import { index as teamsIndex } from '@/routes/teams';
import { index as enquiriesIndex } from '@/routes/enquiries';
import { index as ownersIndex } from '@/routes/owners';
import { type NavItem } from '@/types';
import AppLogo from './AppLogo.vue';

const { canSeeNavItem } = useRole();

// All navigation items with optional role restrictions
const allNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Instructors',
        href: instructorsIndex(),
        icon: GraduationCap,
        roles: ['owner'], // Only visible to owners
        restrictedOwnerVisible: true,
    },
    {
        title: 'Students',
        href: pupilsIndex(),
        icon: Users,
        restrictedOwnerVisible: true,
    },
    {
        title: 'Lessons booked',
        href: lessonsBookedIndex(),
        icon: CalendarCheck,
        roles: ['owner'],
        restrictedOwnerVisible: true,
    },
    {
        title: 'Transfer Student',
        href: studentTransfersIndex(),
        icon: ArrowRightLeft,
        roles: ['owner'],
        restrictedOwnerVisible: true,
    },
    {
        title: 'Merge Instructors',
        href: instructorMergesIndex(),
        icon: GitMerge,
        roles: ['owner'],
    },
    {
        title: 'Data Import',
        href: importsIndex(),
        icon: DatabaseZap,
        roles: ['owner'],
    },
    {
        title: 'Packages',
        href: packagesIndex(),
        icon: Package,
        roles: ['owner'],
    },
    {
        title: 'Discount Codes',
        href: discountCodesIndex(),
        icon: Percent,
        roles: ['owner'],
    },
    {
        title: 'Gift Vouchers',
        href: giftVouchersIndex(),
        icon: Gift,
        roles: ['owner'],
    },
    {
        title: 'Reports',
        href: reportsIndex(),
        icon: FileText,
    },
    {
        title: 'Push Notifications',
        href: pushNotificationsIndex(),
        icon: Bell,
        roles: ['owner'],
    },
    {
        title: 'Email templates',
        href: emailTemplatesIndex(),
        icon: Mail,
        roles: ['owner'],
    },
    {
        title: 'Workflows',
        href: workflowsIndex(),
        icon: Workflow,
        roles: ['owner'],
    },
    {
        title: 'Support Messages',
        href: supportMessagesIndex(),
        icon: MessageSquare,
        roles: ['owner'],
        restrictedOwnerVisible: true,
    },
    {
        title: 'Enquiries',
        href: enquiriesIndex(),
        icon: Inbox,
        roles: ['owner'],
        restrictedOwnerVisible: true,
    },
    {
        title: 'Resources',
        href: resourcesIndex(),
        icon: BookOpen,
        roles: ['owner'], // Only visible to owners
    },
    {
        title: 'Hazard Perception',
        href: hazardPerceptionIndex(),
        icon: TrafficCone,
        roles: ['owner'],
    },
    {
        title: 'HMRC / Tax',
        href: '/hmrc',
        icon: ShieldCheck,
        roles: ['instructor'],
    },
    {
        title: 'Lesson Deletion Requests',
        href: lessonDeletionRequestsIndex(),
        icon: CalendarX,
        roles: ['owner'],
        restrictedOwnerVisible: true,
    },
    {
        title: 'Owner Access',
        href: ownersIndex(),
        icon: UserCog,
        roles: ['owner'],
    },
    {
        title: 'Settings',
        href: profileEdit(),
        icon: Settings,
        restrictedOwnerVisible: true,
    },
    {
        title: 'Integrations',
        href: integrationsIndex(),
        icon: Plug,
    },
];

// Filter nav items based on user role
const page = usePage();

const supportUnreadCount = computed(
    () => page.props.supportInbox?.unread_count ?? 0,
);
const pendingLessonDeletionCount = computed(
    () => page.props.lessonDeletionRequests?.pending_count ?? 0,
);

const navBadges = computed<Record<string, number>>(() => ({
    'Support Messages': supportUnreadCount.value,
    'Lesson Deletion Requests': pendingLessonDeletionCount.value,
}));

const mainNavItems = computed(() =>
    allNavItems
        .filter((item) =>
            canSeeNavItem(item.roles, item.restrictedOwnerVisible),
        )
        .map((item) =>
            item.title in navBadges.value
                ? { ...item, badge: navBadges.value[item.title] }
                : item,
        ),
);

const footerNavItems: NavItem[] = [];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
