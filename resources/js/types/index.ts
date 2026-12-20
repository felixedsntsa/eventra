export type AuthUser = {
    id: number
    name: string
    email: string
    email_verified: boolean
    is_platform_admin: boolean
    has_organizer_profile: boolean
}

export type SharedProps = {
    auth: {
        user: AuthUser | null
    }
    flash: {
        success: string | null
        error: string | null
    }
    errors: Record<string, string>
}

export type EventStatus = 'draft' | 'published' | 'cancelled' | 'completed'

export type EventType = 'in_person' | 'online'

export type CategoryOption = {
    id: number
    name: string
}

export type OrganizerEventSummary = {
    id: number
    title: string
    status: EventStatus
    status_label: string
    event_type: EventType
    starts_at_display: string | null
    timezone: string | null
    venue: string | null
    capacity: number | null
}

export type EventFormData = {
    id: number
    title: string
    slug: string
    summary: string | null
    description: string | null
    category_id: number | null
    event_type: EventType
    venue_name: string | null
    venue_address: string | null
    online_url: string | null
    starts_at_local: string | null
    ends_at_local: string | null
    timezone: string | null
    registration_opens_at_local: string | null
    registration_closes_at_local: string | null
    capacity: number | null
    status: EventStatus
    status_label: string
}

export type EventStaffMember = {
    id: number
    name: string
    email: string
    assigned_at_display: string | null
    assigned_by_name: string | null
}

export type CheckInOutcome = 'valid' | 'already_checked_in' | 'invalid' | 'revoked' | 'wrong_event' | 'cancelled'

export type CheckInResult = {
    outcome: CheckInOutcome
    label: string
    reference: string | null
    attendee_name: string | null
    method_label: string | null
    checked_in_at_display: string | null
}

export type EventCheckInSummary = {
    id: number
    title: string
    status: EventStatus
    status_label: string
    starts_at_display: string | null
    timezone: string | null
    venue: string | null
    capacity: number | null
    checked_in_count: number
}

export type Paginated<T> = {
    data: T[]
    current_page: number
    last_page: number
    from: number | null
    to: number | null
    total: number
    prev_page_url: string | null
    next_page_url: string | null
}

export type PublicCategoryOption = {
    slug: string
    name: string
}

export type PublicEventSummary = {
    id: number
    slug: string
    title: string
    summary: string | null
    category: string | null
    category_slug: string | null
    event_type: EventType
    starts_at_display: string | null
    timezone: string | null
    venue: string | null
    capacity: number | null
}

export type RegistrationStatus = 'open' | 'not_open' | 'closed' | 'cancelled'

export type TicketStatus = 'valid' | 'checked_in' | 'revoked'

export type ParticipantRegistrationStatus = 'confirmed' | 'cancelled'

export type AdminCategory = {
    id: number
    name: string
    slug: string
    description: string | null
    is_active: boolean
    events_count: number
}

export type AdminActivityEntry = {
    id: number
    actor_name: string
    action: string
    action_label: string
    subject_label: string
    detail?: string | null
    created_at_display: string | null
}

export type AdminEventSummary = {
    id: number
    title: string
    slug: string
    status: EventStatus
    status_label: string
    event_type: EventType
    event_type_label: string
    starts_at_display: string | null
    timezone: string | null
    organizer_name: string | null
    organizer_email: string | null
    registrations_count: number
    confirmed_registrations_count: number
    can_cancel: boolean
}

export type AdminUserSummary = {
    id: number
    name: string
    email: string
    email_verified: boolean
    is_platform_admin: boolean
    has_organizer_profile: boolean
    is_suspended: boolean
    suspended_at_display: string | null
    suspension_reason: string | null
    created_at_display: string | null
    can_moderate: boolean
    is_self: boolean
}

export type EventAnalytics = {
    event: {
        id: number
        title: string
        status: EventStatus
        status_label: string
        starts_at_display: string | null
        timezone: string | null
        venue: string | null
    }
    registrations: {
        total: number
        confirmed: number
        cancelled: number
    }
    capacity: {
        total: number | null
        used: number
        utilization_percent: number | null
    }
    tickets: {
        total: number
        valid: number
        checked_in: number
        revoked: number
    }
    check_ins: {
        total: number
        rate_percent: number | null
    }
}

export type EventParticipant = {
    id: number
    name: string
    email: string
    registration_status: ParticipantRegistrationStatus
    registration_status_label: string
    registered_at_display: string | null
    ticket_reference: string | null
    ticket_status: TicketStatus | null
    ticket_status_label: string | null
    checked_in_at_display: string | null
}

export type TicketFilter = 'upcoming' | 'past'

export type AttendeeTicketSummary = {
    reference: string
    event_title: string
    event_slug: string
    event_status: EventStatus
    event_status_label: string
    starts_at_display: string | null
    timezone: string | null
    venue: string | null
    ticket_status: TicketStatus
    ticket_status_label: string
}

export type AttendeeTicketDetail = {
    reference: string
    status: TicketStatus
    status_label: string
    issued_at_display: string | null
    checked_in_at_display: string | null
    qr_data_uri: string
    attendee_name: string
    event: {
        title: string
        slug: string
        status: EventStatus
        status_label: string
        starts_at_display: string | null
        ends_at_display: string | null
        timezone: string | null
        event_type: EventType
        venue_name: string | null
        venue_address: string | null
    }
}

export type PublicEventDetail = {
    slug: string
    title: string
    summary: string | null
    description: string | null
    category: {
        name: string
        slug: string
    } | null
    event_type: EventType
    status: EventStatus
    status_label: string
    starts_at_display: string | null
    ends_at_display: string | null
    registration_opens_at_display: string | null
    registration_closes_at_display: string | null
    timezone: string | null
    venue_name: string | null
    venue_address: string | null
    capacity: number | null
    organizer: {
        display_name: string
        description: string | null
    } | null
    registration_status: RegistrationStatus
    registration_status_label: string
}
