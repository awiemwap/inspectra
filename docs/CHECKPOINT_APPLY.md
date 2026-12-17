# Apply v0.17.1 documentation / hotfix checkpoint safely

If your locally verified candidate plus final test hotfix is already installed, only update the checkpoint files; the full source is provided for handover/backup reference. Existing production implementation was not changed. The ZIP is a reconstructed source checkpoint, NOT a complete disaster recovery backup. Local android/, pubspec.lock, .env, Firebase client and service-account JSON, release signing, customer data, private files, DB and generated dependencies must remain untouched.

1. Download ZIP outside repo and extract to a new empty temporary directory. From extracted folder, run Git Bash: sha256sum -c docs/releases/v0.17.1-checkpoint-full.sha256. Do not use the historical candidate hash manifest for this checkpoint.
2. Review all changes listed in docs/releases/v0.17.1-checkpoint-files.sha256. If local test hotfix is already correct, retain your version or replace with equivalent verified fixture. Do not overwrite locally accepted changes without inspecting diff.
3. Copy only those files at identical relative paths; copy the two current manifest files themselves if desired (full manifest describes archive, not local live tree). No migrations, npm build, Android build, composer or flutter dependency upgrade needed just for checkpoint.
4. Git Bash in backend: php artisan optimize:clear; php artisan test --filter=test_asset_profile_respects_history_entitlement_without_hiding_asset; php artisan test. Use only isolated test config already provided. Previous full suite owner confirms passed; rerun after update for exact final log.
5. Git Bash in C:/Projects/inspectra:
   
        git status --short
        git diff --check
        git add -- AGENTS.md README.md CHANGELOG.md docs mobile/README.md backend/tests/Feature/MobileApiTest.php
        git diff --cached --check
        git diff --cached --name-only
        git diff --cached --stat

   Inspect all staged paths and ensure no secrets or customer data. If prior accepted app code is not yet committed, explicitly stage the reviewed implementation files as well (not just docs). Check local working tree before tag; do not commit incomplete or unrelated changes.

        git commit -m "chore: accept INSPECTRA v0.17.1 and update release handover"
        git tag --list v0.17.1

   Only if tag does not yet exist and the complete verified source is committed:

        git tag -a v0.17.1 -m "INSPECTRA v0.17.1 development accepted"
        git push origin main
        git push origin v0.17.1

   If v0.17.1 tag exists, do NOT move/force-push it; push docs commit to branch and optionally create a new distinct checkpoint tag (v0.17.1-checkpoint.1) after confirming it is unused. If no remote main, verify actual branch/remote first. No Git operation performed in preparation workspace.

## Resume
Attach this ZIP to the next chat or point Codex at the actual committed repo. Use the Indonesian prompt in START_NEW_CHAT.md. Do not resend credentials or live data. 
