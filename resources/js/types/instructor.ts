export interface Instructor {
  id: number
  name: string
  email: string
  phone: string | null
  connection_status: 'connected' | 'not_connected'
  onboarding_email_sent: boolean
  onboarding_email_last_sent_at: string | null
  signed_up: boolean
  stripe_connected: boolean
  availability_added: boolean
  setup_complete: boolean
  available_slots_by_week: number[]
  total_available_slots: number
  low_availability: boolean
  open_slots_4_weeks: number
  booked_slots_4_weeks: number
  total_slots_4_weeks: number
  open_slots_2_weeks: number
  availability_rate: number
  needs_leads: boolean
  availability_status: 'available' | 'full'
  availability_status_reason: string | null
  availability_status_reason_label: string | null
  availability_status_notes: string | null
  availability_status_changed_at: string | null
  pupils_count: number
  last_sync: string
  pending_deletion_on: string | null
}

export interface LowAvailabilitySettings {
  weeks: number
  min_slots_per_week: number
}

export interface InstructorDetail {
  id: number
  name: string
  email: string
  pin: string | null
  phone: string | null
  postcode: string | null
  bio: string | null
  rating: number | null
  transmission_type: 'manual' | 'automatic' | 'both'
  status: string
  availability_status?: 'available' | 'full'
  availability_status_reason?: string | null
  availability_status_reason_label?: string | null
  availability_status_notes?: string | null
  availability_status_changed_at?: string | null
  pdi_status: string | null
  address: string | null
  avatar: string | null
  stats: InstructorStats
  booking_hours: BookingHours
  locations: Location[]
  hmrc_connected?: boolean
  welcome_email_pending?: boolean
  welcome_email_last_sent_at?: string | null
  signed_up?: boolean
  app_onboarding_step?: number
  app_onboarding_complete?: boolean
  pending_deletion?: InstructorPendingDeletion | null
  upcoming_lessons_count?: number
  calendar_feed?: CalendarFeedLinks | null
}

export interface CalendarFeedLinks {
  url: string
  webcal_url: string
  google_url: string
}

export interface InstructorPendingDeletion {
  scheduled_for: string
  requested_at: string
  staff_requested: boolean
}

export interface InstructorStats {
  current_pupils: number
  passed_pupils: number
  archived_pupils: number
  waiting_list: number
  open_enquiries: number
}

export interface BookingHoursWeek {
  label: string
  start_date: string
  end_date: string
  hours: number
}

export interface BookingHours {
  weeks: BookingHoursWeek[]
}

export interface CreateInstructorData {
  name: string
  email: string
  phone?: string
  bio?: string
  transmission_type: 'manual' | 'automatic' | 'both'
  status?: string
  pdi_status?: string
  address?: string
  postcode?: string
  latitude?: number
  longitude?: number
}

export interface FormOption {
  value: string
  label: string
}

export interface InstructorFormOptions {
  status: FormOption[]
  pdi_status: FormOption[]
  transmission_type: FormOption[]
  availability_full_reasons?: FormOption[]
}

export interface Location {
  id: number
  postcode_sector: string
}

export interface Package {
  id: number
  name: string
  description: string | null
  total_price_pence: number
  lessons_count: number
  lesson_price_pence: number
  formatted_total_price: string
  formatted_lesson_price: string
  active: boolean
  is_one_off?: boolean
  visible_to_pupils?: boolean
  is_platform_package: boolean
  is_bespoke_package: boolean
}

export interface Calendar {
  id: number
  instructor_id: number
  date: string
  calendar_items: CalendarItem[]
  created_at: string
  updated_at: string
}

export interface CalendarItem {
  id: number
  calendar_id: number
  start_time: string
  end_time: string
  is_available: boolean
  status: 'draft' | 'reserved' | 'booked' | 'completed' | null
  notes: string | null
  unavailability_reason: string | null
  created_at: string
  updated_at: string
}

export type RecurrencePattern = 'none' | 'weekly' | 'biweekly' | 'monthly'
export type CalendarItemTypeValue = 'slot' | 'travel' | 'practical_test'

export interface CalendarItemFormData {
  date: string
  start_time: string
  end_time: string
  is_available: boolean
  notes?: string
  unavailability_reason?: string
  recurrence_pattern?: RecurrencePattern
  recurrence_end_date?: string
  travel_time_minutes?: number | null
  is_practical_test?: boolean
}

export interface ReflectiveLogData {
  what_i_learned: string | null
  what_went_well: string | null
  what_to_improve: string | null
  additional_notes: string | null
}

export interface CalendarItemResponse {
  id: number
  calendar_id: number
  date: string
  start_time: string
  end_time: string
  is_available: boolean
  status: string | null
  item_type: CalendarItemTypeValue
  travel_time_minutes: number | null
  parent_item_id: number | null
  notes: string | null
  unavailability_reason: string | null
  /** The pupil's student ID; null when the slot is unnamed (e.g. a learner's own unpaid checkout). */
  student_id?: number | null
  student_name: string | null
  is_paid: boolean | null
  /** Under 48 hours' notice. Informational: late cancellations are never paid out. */
  /** Pupil pays the instructor in cash at the lesson (no Stripe). */
  is_cash?: boolean | null
  payment_method?: 'card' | 'alternative' | null
  is_alternative_payment?: boolean | null
  alternative_payment_allowed?: boolean | null
  can_confirm_alternative_payment?: boolean | null
  can_sign_off_with_alternative_payment?: boolean | null
  can_mark_alternative_payment_paid?: boolean | null
  paid_by_alternative_method?: boolean | null
  is_late_cancellation?: boolean | null
  /** Booking still awaiting its first payment: cancelling cancels the whole booking. */
  awaiting_payment?: boolean | null
  /** Package week booked onto a time already taken; the DRIVE team is rearranging it with the pupil. */
  is_provisional?: boolean
  /** Can be taken out of the diary but kept in its booking to rebook later (confirmed booking only). */
  can_bank?: boolean
  /** Booked by Head Office: instructors can only reschedule it, not cancel it. */
  booked_by_head_office?: boolean
  /** Name of the package the lesson belongs to. */
  package_name?: string | null
  /** Who rearranges a provisional lesson: the instructor when they booked the clash, otherwise the DRIVE team. */
  provisional_handled_by?: 'instructor' | 'drive_team' | null
  lesson_id: number | null
  order_id: number | null
  future_siblings_count: number
  mileage: number | null
  amount_pence: number | null
  summary: string | null
  reflective_log: ReflectiveLogData | null
  recurrence_pattern: RecurrencePattern
  recurrence_end_date: string | null
  recurrence_group_id: string | null
  has_open_offer?: boolean
}

export interface InstructorPayout {
  id: number
  amount_pence: number
  formatted_amount: string
  status: 'pending' | 'paid' | 'failed'
  failure_code: string | null
  failure_message: string | null
  paid_manually: boolean
  manual_payment_reference: string | null
  paid_at: string | null
  created_at: string
  stripe_transfer_id: string | null
  student_name: string | null
  package_name: string | null
  lesson_date: string | null
  lesson_start_time: string | null
  lesson_end_time: string | null
}

/** A reason that can be picked when cancelling a booked lesson. */
export interface CancellationReasonOption {
  value: string
  label: string
  cancelled_by: 'pupil' | 'instructor' | 'other'
  details_required: boolean
}
