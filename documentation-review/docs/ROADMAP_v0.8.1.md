# UI Foundation, Theme & Localization
| Stage | Deliverable | Gate |
|---|---|---|
| Alpha.1 | Registry, tokens, reusable components, audit | 265 baseline + 3 tests, visual parity |
| Alpha.1.1 | Custom Filament theme and CSS integration (34/34 UAT PASS) | 268 tests PASS |
| Alpha.2 | Locale middleware, switcher, fallback, Livewire requests | locale isolation and persistence |
| Alpha.3 | Existing module translations, stable codes | translation coverage, all workflows |
| Alpha.4 | Built-in theme integration, layout variants, density | visual and interaction matrix |
| Alpha.5 | Tenant branding, validated private logo storage | tenant isolation, upload security |
| Alpha.6 | User preferences and settings | tenant/user precedence and authorization |
| Alpha.7 | Security, accessibility, regression | full suite and browser UAT |
Then v0.9.0 Dashboard & Reporting. User content translation is separate; no arbitrary executable templates. Platform defaults < tenant settings < permitted user preferences. No permission changes based on presentation.


## Alpha.2 localization update
Alpha.1.1 user-confirmed 34/34 UAT and 268 tests PASS. Alpha.2 introduces en/id allowlist, authenticated user-keyed session preference, persistent panel middleware, user menu actions and pilot analytics labels. Default/fallback English. Preserve stored codes, UTC dates, CSV contract, authorization and theme. No database migration. Full navigation and content translation deferred to Alpha.3; permanent preferences to Alpha.6. Target 271 tests, runtime pending.
