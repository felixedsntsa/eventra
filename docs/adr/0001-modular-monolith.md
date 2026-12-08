# ADR 0001: Use a Modular Monolith

- Status: Accepted baseline
- Decision: Build Eventra as one Laravel application with clear domain/application boundaries.
- Context: MVP needs transactional workflows across events, registrations, tickets, and check-ins. Microservices would add operational complexity without a demonstrated need.
- Consequences: Simpler deployment and transactions; enforce module boundaries in code and tests. Extract services only when scaling/team boundaries justify it.
