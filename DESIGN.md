# Derma Vault design system

Approved visual direction: Korean editorial archive, warm ivory, charcoal and restrained teal. This implements the already approved direction without another concept round.

The public home page introduces the archive with a large Korean editorial headline, observational seminar photography and a typographic directory. The approved-member home is a compact recent-content desk: a short greeting, registered-seminar countdown, latest videos, materials, upcoming seminars and notices. Registered seminars are sourced from the member's `derma_registered_seminar_ids` profile metadata, which an external registration integration or an administrator sync can update; external registration itself remains outside this site. Public visitors see only generic collection descriptions. No real clinical content or efficacy claims were supplied. Any provisioned demonstration entries must explicitly include `예시` in their titles.

Color tokens: paper `#F7F6F2`, white surface `#FFFFFF`, ink `#242B29`, secondary ink `#606761`, teal `#175C50`, pale teal `#E6EEEA`, divider `#D7DBD4`, danger `#A4312A`. Text uses readable contrast; teal denotes actions, selected state and membership status. No gradients, decorative glass or invented clinical outcome imagery.

Typography: self-hosted Pretendard Variable v1.3.9, falling back to Korean sans-serif during load. Its SIL Open Font License is shipped alongside the font. Editorial headlines use generous leading, balanced wrapping and tracking no tighter than -0.04em. Body text is 16px with 1.75 line height; form controls stay at least 16px on mobile. The Latin wordmark uses a compact weighted sans-serif. Date and duration numerals are tabular.

Layout: 1248px maximum content width with fluid gutters; 88px desktop masthead; a dense asymmetric home introduction that balances headline, seminar photograph and archive directory; archive results use flat typographic cards with 16:10 covers. Materials and announcements use divider-separated rows. Reading surfaces cap prose at 72ch. The desktop navigation becomes an accessible disclosure at 900px. All action targets are at least 44px high; the smallest viewport is 320px.

Photography: hero imagery uses natural, observational continuing-education scenes rather than clinical claims or staged beauty advertising. Faces do not address the camera, patients and procedures are absent, and photographic texture remains believable. Images are decorative, locally hosted and crop responsively without carrying text or essential information.

Interaction: keyboard-visible teal focus outlines, branded selection and caret, explicit error/empty/loading states. Native selects and server-submitted search preserve URLs and pagination. One authored motion is the directory row's arrow sliding toward its destination; reduced-motion preference disables transitions. No content is hidden behind entrance animation.

Iconography: use the existing Solar Bold Duotone set by 480 Design for interface and content-category icons. Selected SVG paths are embedded locally, inherit the surrounding teal or charcoal color, and stay decorative to assistive technology. Context icons may lead archive categories and process steps; primary navigation remains text-led. Attribution and the CC BY 4.0 license are stored in `assets/icons/SOLAR-LICENSE.md`.

Authorization: protected archives and single pages require the plugin's approved membership policy before rendering. Logged-out visitors go to sign-in; pending/rejected members go to status. Publication dates are checked in queries and single routes. Registration sends a nonce-protected multipart form to the plugin; credentials are never embedded in page code. Materials receive signed URLs only after authenticated REST access.

Source boundaries: `assets/css/tokens.css` owns shared tokens; `assets/css/app.css` owns composition and states; `parts/content-card.php` owns reusable archive items; `parts/material-viewer.php` is the protected file-viewer integration boundary. UI content comes from WordPress and escapes output. Default WordPress themes remain untouched.

Brand mark: the demo identity pairs the existing lowercase `derma vault` wordmark with a restrained teal monogram. A circular archive orbit contains an interlocking D/V line, suggesting continuity between clinical learning and protected knowledge. The mark stays teal, ivory and charcoal without gradients. `assets/brand/logo.svg` is the horizontal source, `logo-mark.svg` is the interface mark, and favicon/Apple touch variants use the same geometry.
