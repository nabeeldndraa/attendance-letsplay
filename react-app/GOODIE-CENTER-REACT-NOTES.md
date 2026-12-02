# React app integration note

The React application from the V24 review source has been placed in this repository's `react-app/` directory.

The supplied `gemini-svg.svg` asset has been renamed to `public/ui/category-icons/avatar-hair-icon.svg` and wired to the Hair category icon in PetScreen.

The eight Goodie Center merchandise display records and prices are centralized in `src/merchandise/catalog.js`. This is display data only; do not use it as a trusted source for price or balance.

No files under `laravel/` were changed. See `../GOODIE-CENTER-LARAVEL-TEAM-REQUIREMENTS.md` (repository root) for the backend team's implementation checklist and proposed API contract.

## V26 frontend preview assets

- Added local Goodie Center placeholder images under `public/goodies/`.
- Seven merchandise items use the normal Common slot treatment; the black T-shirt uses the gold Special slot.
- The preview slots are display-only placeholders while final Goodie artwork/backend catalog integration is still being prepared.
- Added `usePetSounds` with `zzfx` presets and a persisted `pet_sfx_muted` preference. The existing header sound control now also controls the procedural SFX.
- Restored the supplied happy and sad pet mouth SVG files in `public/cosmetics/pet/expressions/`.
- Laravel files were not intentionally modified.


## V26 Goodie Center visual redemption preview

- Merchandise cards now use the same clickable square item-slot pattern as pet cosmetics. Common goods use the normal slot; the black T-shirt is Special and uses the gold slot treatment.
- The supplied product images are stored in `public/goodies/` and used in the slot and item preview.
- Clicking a goodie opens its preview card and a confirmation step. Confirming creates a demo voucher code and a clearly marked decorative QR preview.
- Demo redemption uses a frontend-only preview balance and local component state. It does **not** call Laravel, deduct real Attendance Points, reserve stock, or issue a valid voucher.
- Replace this simulation with the agreed Laravel catalog/redeem/voucher APIs before production use.
- Pet section buttons now layer the new ZzFX click blip over existing interaction cues. Feeding, level-up, warning, and clock-in presets remain distinct.
- Happy and sad pet-mouth SVGs are also embedded as Vite raw imports in `PetArtwork.jsx`, avoiding environment-dependent runtime asset URLs. The original supplied SVGs remain in `public/cosmetics/pet/expressions/` as well.
