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
    [key: string]: unknown
}
