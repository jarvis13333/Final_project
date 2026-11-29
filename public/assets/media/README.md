# Arch portal media (optional drop-ins)

Static fallback (required for preview today):

- `public/assets/images/arch-portal.jpg`

Optional upgrades — place files here; `arch.php` auto-detects and falls back to the JPG when missing:

- `public/assets/media/arch-portal.mp4` — looping muted background video
- `public/assets/media/arch-portal.glb` — reserved 3D hook (`data-arch-glb` / `#archModelSlot`); no Three.js/`model-viewer` bundled yet

Also accepted later with the same basename: `.gltf` (wire in `arch.php` when needed).

No Node build. Keep files XAMPP-servable under `/public/assets/`.
