# ADR 0002: Use Inertia for the primary web application

- Status: Accepted baseline
- Decision: Use Laravel + Inertia + React + TypeScript for the primary web experience.
- Context: The product is a server-backed web app; a separate REST API is not required for MVP.
- Consequences: Laravel owns routing, validation, authorization, and persistence. Inertia transports page props and navigation. Add API endpoints only for a concrete external/mobile integration requirement.
