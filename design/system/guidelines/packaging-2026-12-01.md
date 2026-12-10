# Packaging, 2026-12-01: removed duplicate files

Packaging only. No approved rule, token value or component API changed. Logged in the README's Approved decisions log, 2026-12-01.

Each file below was a byte-for-byte copy of the file in the "Copy that stays" column. Both SHA-256 values were computed from `KlassApp_Design_System_5.zip` (1 December 2026) before removal, and they matched for every row, so no content was lost.

Not touched: `uploads/`, `handoff/emails/`, and the `support.js` and `ds-base.js` copies inside each template. The grouped component folders (`components/actions`, `brand`, `core`, `data-display`, `forms`, `surfaces`) stay, because `_ds_manifest.json` and `components/bundle.js` still use their `.jsx` and card files; only their duplicate `.d.ts` and `.prompt.md` files were removed.

**308 files removed:**

- `components/actions/`: 1
- `components/brand/`: 6
- `components/core/`: 2
- `components/data-display/`: 3
- `components/forms/`: 3
- `components/surfaces/`: 3
- `klassapp-handoff-2026-09-28/`: 53
- `klassapp-handoff-2026-09-29/`: 109
- `klassapp-handoff-2026-09-29-docs/`: 56
- `klassapp-handoff-2026-09-30-avatar/`: 1
- `klassapp-handoff-2026-09-30-profiles/`: 17
- `klassapp-handoff-2026-10-01-documents/`: 17
- `klassapp-handoff-2026-10-08-admin-mvp/`: 21
- `klassapp-handoff-2026-10-08-toshi-mobile/`: 16

## `components/actions/` (1 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `components/actions/Button.d.ts` | `components/Button/Button.d.ts` | `dc3036859fdc87f5c4a92c6c3060d5f03e82118bc1383d3cca1054e27c600aeb` |

## `components/brand/` (6 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `components/brand/GoogleDriveMark.d.ts` | `components/GoogleDriveMark/GoogleDriveMark.d.ts` | `db137b17758fc2f88aca6f50b50d2f0c2726728fc7690ffed5ccd9c8151bf5a7` |
| `components/brand/GoogleDriveMark.prompt.md` | `components/GoogleDriveMark/README.md` | `13d060be6a18e9012ec336d610285c13e30f2c92146542c465d44344679ab4eb` |
| `components/brand/SlackMark.d.ts` | `components/SlackMark/SlackMark.d.ts` | `1b9d7bbebf9fad16e54e133f51fe21bdee6a813dcb2745759b42b552ca372bfc` |
| `components/brand/SlackMark.prompt.md` | `components/SlackMark/README.md` | `145a834f6535c9d0d00e2d95af717527258efe368da8aaafef452da9e7a7a4c0` |
| `components/brand/WhatsAppMark.d.ts` | `components/WhatsAppMark/WhatsAppMark.d.ts` | `a54276a4139ea393847039d9d62f88e40ff74b59f3f43775832445cdc9a93002` |
| `components/brand/WhatsAppMark.prompt.md` | `components/WhatsAppMark/README.md` | `f843c6e09b3343b895a17112ce5f70997e3832bfc1275d6ade63e50fb1dd0e61` |

## `components/core/` (2 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `components/core/Icon.d.ts` | `components/Icon/Icon.d.ts` | `a4af02b26b3f7ded32b6ef4e2538d36799a0a78841219eef88b162d311f5c4ca` |
| `components/core/Icon.prompt.md` | `components/Icon/README.md` | `c1e83b771db414bf0c8df36a8d0382e75895a965f1e0688203143c1ccb90c893` |

## `components/data-display/` (3 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `components/data-display/KpiCard.d.ts` | `components/KpiCard/KpiCard.d.ts` | `1734092fca3203cdd27c523930357f5cbfb2644b485fdc438c765b109ae2ff11` |
| `components/data-display/KpiCard.prompt.md` | `components/KpiCard/README.md` | `7f6c71cb1b959fc610ba57e74f71fa935ae24b21aad39dc733385d191749f4b7` |
| `components/data-display/Table.d.ts` | `components/Table/Table.d.ts` | `6c672e7d7b7d0d7176690a16e2161479e665e3006f35b200c8afd34d56d2fee7` |

## `components/forms/` (3 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `components/forms/Checkbox.d.ts` | `components/Checkbox/Checkbox.d.ts` | `61388633d1d90ecfc7da945957404611ccdcf9180a28bfc3c37f52442243944b` |
| `components/forms/Checkbox.prompt.md` | `components/Checkbox/README.md` | `831ebc9e78914007f504f440d9203228aa8c26cccc98a0ee24205a12cc92cba9` |
| `components/forms/FormGroup.d.ts` | `components/FormGroup/FormGroup.d.ts` | `9b7c5e500df29e015138bda36486239cb82b2cea20a802aecdc4614c9cc15131` |

## `components/surfaces/` (3 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `components/surfaces/Badge.d.ts` | `components/Badge/Badge.d.ts` | `b24dba30db6c90f4c8bf5d614728a1eb7c1b54f30a5c86101fdb748d73b008e5` |
| `components/surfaces/Card.d.ts` | `components/Card/Card.d.ts` | `a3bd93404610a7b325656c3b18cc0d76ac9a0f6164adf01fcab153c9cd1e3ff3` |
| `components/surfaces/Card.prompt.md` | `components/Card/README.md` | `68ae5a938dfb43d55f847858d21781ab7b118b48adefa7e26a74b56a45e05c2b` |

## `klassapp-handoff-2026-09-28/` (53 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `klassapp-handoff-2026-09-28/A-handoff-app-resync.md` | `guidelines/handoff-2026-09-28-app-resync.md` | `1190d567d835426078fc6001185d780d3f50412e3325d6761250102994846b94` |
| `klassapp-handoff-2026-09-28/B-copy-corrections-production.md` | `guidelines/copy-corrections-2026-09-28.md` | `43510f77d8192e644e438af2c4c37b676536a1a6d8a619515cab3b30b7f40ad7` |
| `klassapp-handoff-2026-09-28/B-emails-code/app/Support/MailContent.php` | `handoff/emails/app/Support/MailContent.php` | `f68166c494814af7634bd60d3057ee84690b102915ff520fddfd827f5dbabe68` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/emails/co-admin-invite-link.blade.php` | `handoff/emails/resources/views/emails/co-admin-invite-link.blade.php` | `9a093a0271c4956893cc4ec3dfe847ae602b229bb84ef74b97502e293c1b6ff9` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/emails/co-admin-promoted.blade.php` | `handoff/emails/resources/views/emails/co-admin-promoted.blade.php` | `ba87fb9c13494ddfa6fc5755d3fbcf31bc802f2697931aa0506213004edef088` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/emails/mailcontent-text.blade.php` | `handoff/emails/resources/views/emails/mailcontent-text.blade.php` | `c72d2383436d83b9ebf9f88e412e940bce92692bb6728085d5df0a8a308f3238` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/emails/mailcontent.blade.php` | `handoff/emails/resources/views/emails/mailcontent.blade.php` | `b9de8f75b2c50a54a195d6a2e19a3f61117315af5d03acf9bbf2e4c06b49a511` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/emails/registration_otp.blade.php` | `handoff/emails/resources/views/emails/registration_otp.blade.php` | `2e297afe398961a9a4f5d1ce5c6a8903f23baa44d61acd0a7cb758f396be1266` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/emails/reset_password_code.blade.php` | `handoff/emails/resources/views/emails/reset_password_code.blade.php` | `eafb037a315bb4be9f3423893d59f97efc6471007730fd3d063cc1864a02a7bd` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/emails/teacher-invite-link.blade.php` | `handoff/emails/resources/views/emails/teacher-invite-link.blade.php` | `a778dd1c78fb5aeae0ddd140719958b78af1b4fa32cad849b580f14f56569406` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/vendor/mail/html/button.blade.php` | `handoff/emails/resources/views/vendor/mail/html/button.blade.php` | `f8cd781329639ad424577a6c3c887ac62051b7c8f48340a2cf06f16641eaf88a` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/vendor/mail/html/code.blade.php` | `handoff/emails/resources/views/vendor/mail/html/code.blade.php` | `f610387b0d4ce8a9f8a73db448ffdc0403009eb3cdbc53f52e5df2cad1bfe73b` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/vendor/mail/html/footer.blade.php` | `handoff/emails/resources/views/vendor/mail/html/footer.blade.php` | `e4941791e80526315936aafe51985d6556012110a999414077130c58d9967f8d` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/vendor/mail/html/header.blade.php` | `handoff/emails/resources/views/vendor/mail/html/header.blade.php` | `4d33856d3e589e6dc8be40f9de76b030060afd16d71b516b6cd16b2925b5a05d` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/vendor/mail/html/layout.blade.php` | `handoff/emails/resources/views/vendor/mail/html/layout.blade.php` | `a801ca4646ff072244848a4a61e0a9e1136b8095d11a74a5f494891f6c6515a0` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/vendor/mail/html/message.blade.php` | `handoff/emails/resources/views/vendor/mail/html/message.blade.php` | `798ab217cfb5f7608a676bca0de59ac81fe845826163f81d3883de11b6b49283` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/vendor/mail/html/subcopy.blade.php` | `handoff/emails/resources/views/vendor/mail/html/subcopy.blade.php` | `21bc5a21a560ace60d64422ac84d5c01aa0c08776e97f4bc6a710511d0901e38` |
| `klassapp-handoff-2026-09-28/B-emails-code/resources/views/vendor/mail/html/themes/klassapp.css` | `handoff/emails/resources/views/vendor/mail/html/themes/klassapp.css` | `2d43a9a5578aaa8402c8ce906ee76746d4b988abd52d8e7daf6248b27523b9ba` |
| `klassapp-handoff-2026-09-28/B-handoff-emails-public.md` | `guidelines/handoff-2026-09-28-emails-public.md` | `c2b307e9213d22ea126c49ba2f6e615521227a66835e4b7573323cffe5fb8002` |
| `klassapp-handoff-2026-09-28/assets/brand/klassapp-horizontal-light.svg` | `assets/brand/klassapp-horizontal-light.svg` | `595ea52b1f056c371f09caee5e2a6e371ccf8339118beebc1e59ff818ff829b7` |
| `klassapp-handoff-2026-09-28/assets/brand/klassapp-icon.svg` | `assets/brand/klassapp-icon.svg` | `aa8b5172ca4174e6be9796d3f91fc36eb8c588bff86741ba586d0c5bd6b53a04` |
| `klassapp-handoff-2026-09-28/assets/email/klassapp-logo-email-2x.png` | `assets/email/klassapp-logo-email-2x.png` | `fe5ccdd2b9389da7a8eeef63774ca1a320bf814087ca5ab41603f0542d846714` |
| `klassapp-handoff-2026-09-28/assets/email/klassapp-logo-email-3x.png` | `assets/email/klassapp-logo-email-3x.png` | `88fbc208cfd95373682c94f59439818b2e222357e4d6739fce660ecb9f9f2b96` |
| `klassapp-handoff-2026-09-28/concepts/emails/contrast.md` | `concepts/emails/contrast.md` | `2a7aadcd1e84c5e749772b97a777bb76971697767dcb3de8f4ec4e6dcfe45d01` |
| `klassapp-handoff-2026-09-28/concepts/emails/emails.json` | `concepts/emails/emails.json` | `a3a42440e10aab2138e80b1e724a039981323bf1409f105d56dafb84b88784c7` |
| `klassapp-handoff-2026-09-28/concepts/emails/index.html` | `concepts/emails/index.html` | `72f0ba24ad7db82764bf399c9b0e0dcb98ec524032bc1cfcab90d500cd4fb51c` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/invite-coadmin.html` | `concepts/emails/previews/invite-coadmin.html` | `27e2ca4d13d9901d4ceea7c9055059d5cb162ed7330feba540c5c00d92e10bd6` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/invite-coadmin.txt` | `concepts/emails/previews/invite-coadmin.txt` | `af8072da0c322098548a93ce6f442c172aacf7885385ec8ab5fa891b90405277` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/invite-teacher.html` | `concepts/emails/previews/invite-teacher.html` | `52bb35b3ee1c9519d76ad83b5a2df87d6a8034fe3f5a16becca872cf30f9f966` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/invite-teacher.txt` | `concepts/emails/previews/invite-teacher.txt` | `f9cffb64ca94e628cea2d08068774bdf214f4a78d0ff6922f59d4c0f5bc88c3d` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/mc-admission_confirmation.html` | `concepts/emails/previews/mc-admission_confirmation.html` | `560daa4e0172c730f5624f6e93d22cd0ff46f5979910d072d9f57d26c7a1b2ba` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/mc-admission_confirmation.txt` | `concepts/emails/previews/mc-admission_confirmation.txt` | `9c679a70196c8ff79d5429d14f8f7bc111312b2b4436bf958b2c1c6ebee40f7d` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/mc-event_reminder.html` | `concepts/emails/previews/mc-event_reminder.html` | `8901e6f82eeca16462201630e71ed9323f3515096156d6e39c34fc63b6453e9d` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/mc-event_reminder.txt` | `concepts/emails/previews/mc-event_reminder.txt` | `59d8116426f1f0b20ad103d8bfbb12469eac62fc6e6e11edf39b049cb8af833a` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/mc-login.html` | `concepts/emails/previews/mc-login.html` | `96d2909d9630fcaeb9afc621eb8c4447ed26a70a1a18197a6494266462c59570` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/mc-login.txt` | `concepts/emails/previews/mc-login.txt` | `c955e2b07a37cf347e89a9d73b387bb7c04a3e6a3efd1e596f764f19153d7c50` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/mc-reset_password.html` | `concepts/emails/previews/mc-reset_password.html` | `85830eb3215eeffc5fc39259aca45e342ff2f31aa8a773ba2dd43f56606ba04c` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/mc-reset_password.txt` | `concepts/emails/previews/mc-reset_password.txt` | `4ca3cf62cc6ea1dc3a2aef4b4452ef409133faf9296327c7546bf769012f3867` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/notification.html` | `concepts/emails/previews/notification.html` | `8e84ce49742f40e8b69a80774efa83e8677479f4388d093287fb4ef02426a7ee` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/notification.txt` | `concepts/emails/previews/notification.txt` | `b31b211484ce2728d14eb17fd71404ba26fb9ae62a95b3f2eda928ddae9991a8` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/otp.html` | `concepts/emails/previews/otp.html` | `9db5d51d81886fd17ad429b66b7a0bc80292be054f473acdae10b9056d50f015` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/otp.txt` | `concepts/emails/previews/otp.txt` | `3ba854b544fc1be9bb34f1ba240980f4a1ade80ae7e12257f46de336b54cc1df` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/promoted.html` | `concepts/emails/previews/promoted.html` | `bc5c16cbba8569d860dec85bb7afb5bf26730830d810ef0edb6eebe4217ee928` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/promoted.txt` | `concepts/emails/previews/promoted.txt` | `473e1f190321e2f0f3d879a05075378dc7c8c54eb0f485489729ad4e438c6f09` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/reset-code.html` | `concepts/emails/previews/reset-code.html` | `9034fdb82e7bf9adee3815f614f645cae85de7fc802c59e46b952058dab16238` |
| `klassapp-handoff-2026-09-28/concepts/emails/previews/reset-code.txt` | `concepts/emails/previews/reset-code.txt` | `0ae3381b2cdf4d98996bd7f281b5ab4c1dfc4eb90ade0c46ba4862671817d7f5` |
| `klassapp-handoff-2026-09-28/concepts/public-pages/pp.css` | `concepts/public-pages/pp.css` | `7bd8f892b3ea40e3146af045f3800e3f095b69ae3bceeba5a845ef68e1394a63` |
| `klassapp-handoff-2026-09-28/concepts/public-pages/screens/admission-step1.html` | `concepts/public-pages/screens/admission-step1.html` | `13d329a073c115caab8733371561a49d395a50826995ae7c23bd349a1c2f003f` |
| `klassapp-handoff-2026-09-28/concepts/public-pages/screens/error-403.html` | `concepts/public-pages/screens/error-403.html` | `66a6ea83ce839c53fb45dcebfca06b801e8f1cfec1db74d5cc3ab4e41b9eea61` |
| `klassapp-handoff-2026-09-28/concepts/public-pages/screens/invite-link.html` | `concepts/public-pages/screens/invite-link.html` | `c9c9fa8b6a3c659e5d1e9492c65cf9ccdd821adfcc1d2cc97abcd987a4a36625` |
| `klassapp-handoff-2026-09-28/concepts/public-pages/screens/invite-set-password.html` | `concepts/public-pages/screens/invite-set-password.html` | `61256b3599bd4aa4babf4295509cce5f32a96e6a14b69c7487d857dc1707c3ab` |
| `klassapp-handoff-2026-09-28/concepts/public-pages/screens/legal.html` | `concepts/public-pages/screens/legal.html` | `1551da8d2e3faf5cfdd506d8f939f0a313b287ca315287152405ce4297dcd514` |
| `klassapp-handoff-2026-09-28/concepts/public-pages/screens/report-link-expired.html` | `concepts/public-pages/screens/report-link-expired.html` | `305c789d4082c3fa67fc534b55d8d40a531d9e2bf6b5b6622f54f465aaea7234` |

## `klassapp-handoff-2026-09-29/` (109 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `klassapp-handoff-2026-09-29/B-emails-code/app/Support/MailContent.php` | `handoff/emails/app/Support/MailContent.php` | `f68166c494814af7634bd60d3057ee84690b102915ff520fddfd827f5dbabe68` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/emails/co-admin-invite-link.blade.php` | `handoff/emails/resources/views/emails/co-admin-invite-link.blade.php` | `9a093a0271c4956893cc4ec3dfe847ae602b229bb84ef74b97502e293c1b6ff9` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/emails/co-admin-promoted.blade.php` | `handoff/emails/resources/views/emails/co-admin-promoted.blade.php` | `ba87fb9c13494ddfa6fc5755d3fbcf31bc802f2697931aa0506213004edef088` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/emails/mailcontent-text.blade.php` | `handoff/emails/resources/views/emails/mailcontent-text.blade.php` | `c72d2383436d83b9ebf9f88e412e940bce92692bb6728085d5df0a8a308f3238` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/emails/mailcontent.blade.php` | `handoff/emails/resources/views/emails/mailcontent.blade.php` | `b9de8f75b2c50a54a195d6a2e19a3f61117315af5d03acf9bbf2e4c06b49a511` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/emails/registration_otp.blade.php` | `handoff/emails/resources/views/emails/registration_otp.blade.php` | `2e297afe398961a9a4f5d1ce5c6a8903f23baa44d61acd0a7cb758f396be1266` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/emails/reset_password_code.blade.php` | `handoff/emails/resources/views/emails/reset_password_code.blade.php` | `eafb037a315bb4be9f3423893d59f97efc6471007730fd3d063cc1864a02a7bd` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/emails/teacher-invite-link.blade.php` | `handoff/emails/resources/views/emails/teacher-invite-link.blade.php` | `a778dd1c78fb5aeae0ddd140719958b78af1b4fa32cad849b580f14f56569406` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/vendor/mail/html/button.blade.php` | `handoff/emails/resources/views/vendor/mail/html/button.blade.php` | `f8cd781329639ad424577a6c3c887ac62051b7c8f48340a2cf06f16641eaf88a` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/vendor/mail/html/code.blade.php` | `handoff/emails/resources/views/vendor/mail/html/code.blade.php` | `f610387b0d4ce8a9f8a73db448ffdc0403009eb3cdbc53f52e5df2cad1bfe73b` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/vendor/mail/html/footer.blade.php` | `handoff/emails/resources/views/vendor/mail/html/footer.blade.php` | `e4941791e80526315936aafe51985d6556012110a999414077130c58d9967f8d` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/vendor/mail/html/header.blade.php` | `handoff/emails/resources/views/vendor/mail/html/header.blade.php` | `4d33856d3e589e6dc8be40f9de76b030060afd16d71b516b6cd16b2925b5a05d` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/vendor/mail/html/layout.blade.php` | `handoff/emails/resources/views/vendor/mail/html/layout.blade.php` | `a801ca4646ff072244848a4a61e0a9e1136b8095d11a74a5f494891f6c6515a0` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/vendor/mail/html/message.blade.php` | `handoff/emails/resources/views/vendor/mail/html/message.blade.php` | `798ab217cfb5f7608a676bca0de59ac81fe845826163f81d3883de11b6b49283` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/vendor/mail/html/subcopy.blade.php` | `handoff/emails/resources/views/vendor/mail/html/subcopy.blade.php` | `21bc5a21a560ace60d64422ac84d5c01aa0c08776e97f4bc6a710511d0901e38` |
| `klassapp-handoff-2026-09-29/B-emails-code/resources/views/vendor/mail/html/themes/klassapp.css` | `handoff/emails/resources/views/vendor/mail/html/themes/klassapp.css` | `2d43a9a5578aaa8402c8ce906ee76746d4b988abd52d8e7daf6248b27523b9ba` |
| `klassapp-handoff-2026-09-29/assets/README.md` | `assets/README.md` | `704b6c7b32a8251081bb4067d5e54f12e9f9b7755e9b3a5f447462b2cce86f93` |
| `klassapp-handoff-2026-09-29/assets/brand/google-drive.svg` | `assets/brand/google-drive.svg` | `ce17f3007b72c1ef6827c790b06cfdb4578815bfe00e3934d5733d14baa043c5` |
| `klassapp-handoff-2026-09-29/assets/brand/klassapp-horizontal-dark.svg` | `assets/brand/klassapp-horizontal-dark.svg` | `9f5c329f39420fb4f1b4faa8373bf442bbcb1474f486269f4d0cb58e6ec67e55` |
| `klassapp-handoff-2026-09-29/assets/brand/klassapp-horizontal-light.svg` | `assets/brand/klassapp-horizontal-light.svg` | `595ea52b1f056c371f09caee5e2a6e371ccf8339118beebc1e59ff818ff829b7` |
| `klassapp-handoff-2026-09-29/assets/brand/klassapp-horizontal-transparent.svg` | `assets/brand/klassapp-horizontal-transparent.svg` | `5b369dd849d810c4c32f17d47d135f0462197356dae740796d197c57b7c8439e` |
| `klassapp-handoff-2026-09-29/assets/brand/klassapp-icon-reversed.svg` | `assets/brand/klassapp-icon-reversed.svg` | `d8c39b55231701d323230b8e4a2724b4f2e980c60981dd1969f696928ea3bafb` |
| `klassapp-handoff-2026-09-29/assets/brand/klassapp-icon.svg` | `assets/brand/klassapp-icon.svg` | `aa8b5172ca4174e6be9796d3f91fc36eb8c588bff86741ba586d0c5bd6b53a04` |
| `klassapp-handoff-2026-09-29/assets/brand/klassapp-stacked-dark.svg` | `assets/brand/klassapp-stacked-dark.svg` | `38935d02f5583ef65fda773723234b1d05253027a64c7e0617821974a7882523` |
| `klassapp-handoff-2026-09-29/assets/brand/klassapp-stacked-light.svg` | `assets/brand/klassapp-stacked-light.svg` | `25eaac83e781f94b999de05c535dfa30dc9672e7aa41a0017f7dcf57ec26f3b0` |
| `klassapp-handoff-2026-09-29/assets/brand/klassapp-stacked.svg` | `assets/brand/klassapp-stacked.svg` | `2a7224d2d170b46ce5ae782fc4966c9b0e8d8838d8816182ae5c4581c3471a90` |
| `klassapp-handoff-2026-09-29/assets/brand/models/anthropic-mark.svg` | `assets/brand/models/anthropic-mark.svg` | `dcbdd69b2c31db2f09837146fb57445d35905287f760ee2cb77c357ebdb4f0d5` |
| `klassapp-handoff-2026-09-29/assets/brand/models/anthropic.svg` | `assets/brand/models/anthropic.svg` | `02133773e370c215e296071de80d8fc7ee321cfc01af4d02f5b421192350ad02` |
| `klassapp-handoff-2026-09-29/assets/brand/models/deepseek-mark.svg` | `assets/brand/models/deepseek-mark.svg` | `78f234d624fb7f25bf16c999e5be6f8a8ad075a4686e1a7f880204b40859e7af` |
| `klassapp-handoff-2026-09-29/assets/brand/models/deepseek.svg` | `assets/brand/models/deepseek.svg` | `aa9ee4932166d5c8d23c1c465096b7c32dc3d7faec2b8b43176300c6c3449521` |
| `klassapp-handoff-2026-09-29/assets/brand/models/google-gemini-mark.svg` | `assets/brand/models/google-gemini-mark.svg` | `5c0535339eb4f38103cddd1ba8c1e3b047ec9132f0e2fa6bc2e724b8770f1454` |
| `klassapp-handoff-2026-09-29/assets/brand/models/google-gemini.svg` | `assets/brand/models/google-gemini.svg` | `441d6818eb79b81b5bbba5b7dc1688170f53ea51ecce824419630f5b0b501231` |
| `klassapp-handoff-2026-09-29/assets/brand/models/moonshot-kimi-mark.svg` | `assets/brand/models/moonshot-kimi-mark.svg` | `3071b5c0510007c7107e1093111fdb8c5d10fc758a14b8dc24a2664fb6186961` |
| `klassapp-handoff-2026-09-29/assets/brand/models/moonshot-kimi.svg` | `assets/brand/models/moonshot-kimi.svg` | `420dea2efd9440144e993be106e7edfa0739f9095b5798fc5bdd63d574985371` |
| `klassapp-handoff-2026-09-29/assets/brand/models/openai-mark.svg` | `assets/brand/models/openai-mark.svg` | `7bb9891d6cb1679d5047a43d928936145869504564395a2b997b5482488798a9` |
| `klassapp-handoff-2026-09-29/assets/brand/models/openai.svg` | `assets/brand/models/openai.svg` | `c4d19174017e079238f16e0d1f918b6d8ab5820671d7cf1a0ddd7a1a1bc035e0` |
| `klassapp-handoff-2026-09-29/assets/brand/models/xai-grok-mark.svg` | `assets/brand/models/xai-grok-mark.svg` | `1832f304f6a477df69301be76bae55c99cf6d52bca19ac8cc965cdea1166bf82` |
| `klassapp-handoff-2026-09-29/assets/brand/models/xai-grok.svg` | `assets/brand/models/xai-grok.svg` | `e9b1ce431aa4f99880ddf79d49fda0d0538266b2aac5b8fc43c4027d30529734` |
| `klassapp-handoff-2026-09-29/assets/brand/models/zhipu-zai-mark.svg` | `assets/brand/models/zhipu-zai-mark.svg` | `f66db0447667741f195950cd75e34e3771b8724acab0695d675119b64effee78` |
| `klassapp-handoff-2026-09-29/assets/brand/models/zhipu-zai.svg` | `assets/brand/models/zhipu-zai.svg` | `7807e43c390b63c6fe5d2369d47a27287679c760add4eb8ae21c88a02cf7fe62` |
| `klassapp-handoff-2026-09-29/assets/brand/slack.svg` | `assets/brand/slack.svg` | `eddc7d8a655041d818ac8d30b824dc9c887ceb9fb4de7e025b8e537c8c079284` |
| `klassapp-handoff-2026-09-29/assets/brand/whatsapp.svg` | `assets/brand/whatsapp.svg` | `190d756da31b68057cb9f60631d233dd1edffd1659bb80c92386cb3698ab8ae1` |
| `klassapp-handoff-2026-09-29/assets/email/klassapp-logo-email-2x.png` | `assets/email/klassapp-logo-email-2x.png` | `fe5ccdd2b9389da7a8eeef63774ca1a320bf814087ca5ab41603f0542d846714` |
| `klassapp-handoff-2026-09-29/assets/email/klassapp-logo-email-3x.png` | `assets/email/klassapp-logo-email-3x.png` | `88fbc208cfd95373682c94f59439818b2e222357e4d6739fce660ecb9f9f2b96` |
| `klassapp-handoff-2026-09-29/concepts/emails/contrast.md` | `concepts/emails/contrast.md` | `2a7aadcd1e84c5e749772b97a777bb76971697767dcb3de8f4ec4e6dcfe45d01` |
| `klassapp-handoff-2026-09-29/concepts/emails/emails.json` | `concepts/emails/emails.json` | `a3a42440e10aab2138e80b1e724a039981323bf1409f105d56dafb84b88784c7` |
| `klassapp-handoff-2026-09-29/concepts/emails/index.html` | `concepts/emails/index.html` | `72f0ba24ad7db82764bf399c9b0e0dcb98ec524032bc1cfcab90d500cd4fb51c` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/invite-coadmin.html` | `concepts/emails/previews/invite-coadmin.html` | `27e2ca4d13d9901d4ceea7c9055059d5cb162ed7330feba540c5c00d92e10bd6` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/invite-coadmin.txt` | `concepts/emails/previews/invite-coadmin.txt` | `af8072da0c322098548a93ce6f442c172aacf7885385ec8ab5fa891b90405277` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/invite-teacher.html` | `concepts/emails/previews/invite-teacher.html` | `52bb35b3ee1c9519d76ad83b5a2df87d6a8034fe3f5a16becca872cf30f9f966` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/invite-teacher.txt` | `concepts/emails/previews/invite-teacher.txt` | `f9cffb64ca94e628cea2d08068774bdf214f4a78d0ff6922f59d4c0f5bc88c3d` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/mc-admission_confirmation.html` | `concepts/emails/previews/mc-admission_confirmation.html` | `560daa4e0172c730f5624f6e93d22cd0ff46f5979910d072d9f57d26c7a1b2ba` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/mc-admission_confirmation.txt` | `concepts/emails/previews/mc-admission_confirmation.txt` | `9c679a70196c8ff79d5429d14f8f7bc111312b2b4436bf958b2c1c6ebee40f7d` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/mc-event_reminder.html` | `concepts/emails/previews/mc-event_reminder.html` | `8901e6f82eeca16462201630e71ed9323f3515096156d6e39c34fc63b6453e9d` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/mc-event_reminder.txt` | `concepts/emails/previews/mc-event_reminder.txt` | `59d8116426f1f0b20ad103d8bfbb12469eac62fc6e6e11edf39b049cb8af833a` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/mc-login.html` | `concepts/emails/previews/mc-login.html` | `96d2909d9630fcaeb9afc621eb8c4447ed26a70a1a18197a6494266462c59570` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/mc-login.txt` | `concepts/emails/previews/mc-login.txt` | `c955e2b07a37cf347e89a9d73b387bb7c04a3e6a3efd1e596f764f19153d7c50` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/mc-reset_password.html` | `concepts/emails/previews/mc-reset_password.html` | `85830eb3215eeffc5fc39259aca45e342ff2f31aa8a773ba2dd43f56606ba04c` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/mc-reset_password.txt` | `concepts/emails/previews/mc-reset_password.txt` | `4ca3cf62cc6ea1dc3a2aef4b4452ef409133faf9296327c7546bf769012f3867` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/notification.html` | `concepts/emails/previews/notification.html` | `8e84ce49742f40e8b69a80774efa83e8677479f4388d093287fb4ef02426a7ee` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/notification.txt` | `concepts/emails/previews/notification.txt` | `b31b211484ce2728d14eb17fd71404ba26fb9ae62a95b3f2eda928ddae9991a8` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/otp.html` | `concepts/emails/previews/otp.html` | `9db5d51d81886fd17ad429b66b7a0bc80292be054f473acdae10b9056d50f015` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/otp.txt` | `concepts/emails/previews/otp.txt` | `3ba854b544fc1be9bb34f1ba240980f4a1ade80ae7e12257f46de336b54cc1df` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/promoted.html` | `concepts/emails/previews/promoted.html` | `bc5c16cbba8569d860dec85bb7afb5bf26730830d810ef0edb6eebe4217ee928` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/promoted.txt` | `concepts/emails/previews/promoted.txt` | `473e1f190321e2f0f3d879a05075378dc7c8c54eb0f485489729ad4e438c6f09` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/reset-code.html` | `concepts/emails/previews/reset-code.html` | `9034fdb82e7bf9adee3815f614f645cae85de7fc802c59e46b952058dab16238` |
| `klassapp-handoff-2026-09-29/concepts/emails/previews/reset-code.txt` | `concepts/emails/previews/reset-code.txt` | `0ae3381b2cdf4d98996bd7f281b5ab4c1dfc4eb90ade0c46ba4862671817d7f5` |
| `klassapp-handoff-2026-09-29/concepts/landing-debox/index.html` | `concepts/landing-debox/index.html` | `387b6fc840c33b48498654955aad7cf12d9a7eb32f63409ea2c37405d091519c` |
| `klassapp-handoff-2026-09-29/concepts/landing-hero-frame/index.html` | `concepts/landing-hero-frame/index.html` | `39544b22637f1b855d925d277de454ed0885e6ccad99c590b6b8ff91be2c2a12` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/index.html` | `concepts/public-pages/index.html` | `7d59468874cd6b13071df774c6a8f4fa193f84ec2f06576b850b00701ad55d5a` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/now/admission-form-375.png` | `concepts/public-pages/now/admission-form-375.png` | `85b0f33a1e19d25a55908f6a156bac4eb33a237fa811a53aec4ee61a6b9433bc` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/now/error-404-375.png` | `concepts/public-pages/now/error-404-375.png` | `919b398e7c9df4000e18a5dccdfd4f235fba81f1ba02d2362a101e92b7e4e685` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/now/invite-invalid-375.png` | `concepts/public-pages/now/invite-invalid-375.png` | `77ac66b945b85791b9c1d9dcf542e4d20fe2a1c01e99afaa86dce44dcde9d0ad` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/now/invite-set-password-375.png` | `concepts/public-pages/now/invite-set-password-375.png` | `954aac252fd444d0e85a7a85c7fedd72c9cf0bf337d1c6a85a3471ce4da9b132` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/now/report-file-link-375.png` | `concepts/public-pages/now/report-file-link-375.png` | `0bbb9f5e921e745adb10d93eed01e93811674db7719f87b1616e01513108826b` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/now/terms-375.png` | `concepts/public-pages/now/terms-375.png` | `7ea42f84e202c2ab1cdeddf440182f30131b0fe51971468e56a9a72d8c2a8b96` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/pp.css` | `concepts/public-pages/pp.css` | `7bd8f892b3ea40e3146af045f3800e3f095b69ae3bceeba5a845ef68e1394a63` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/screens/admission-step1.html` | `concepts/public-pages/screens/admission-step1.html` | `13d329a073c115caab8733371561a49d395a50826995ae7c23bd349a1c2f003f` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/screens/admission.html` | `concepts/public-pages/screens/admission.html` | `c6a8b300eac46f0f42056c318cd7617f4e97d257991150e97709374b430e0e86` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/screens/error-403.html` | `concepts/public-pages/screens/error-403.html` | `66a6ea83ce839c53fb45dcebfca06b801e8f1cfec1db74d5cc3ab4e41b9eea61` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/screens/invite-link.html` | `concepts/public-pages/screens/invite-link.html` | `c9c9fa8b6a3c659e5d1e9492c65cf9ccdd821adfcc1d2cc97abcd987a4a36625` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/screens/invite-set-password.html` | `concepts/public-pages/screens/invite-set-password.html` | `61256b3599bd4aa4babf4295509cce5f32a96e6a14b69c7487d857dc1707c3ab` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/screens/legal.html` | `concepts/public-pages/screens/legal.html` | `1551da8d2e3faf5cfdd506d8f939f0a313b287ca315287152405ce4297dcd514` |
| `klassapp-handoff-2026-09-29/concepts/public-pages/screens/report-link-expired.html` | `concepts/public-pages/screens/report-link-expired.html` | `305c789d4082c3fa67fc534b55d8d40a531d9e2bf6b5b6622f54f465aaea7234` |
| `klassapp-handoff-2026-09-29/concepts/task-c/bg-skeleton.html` | `concepts/task-c/bg-skeleton.html` | `770a5c8933396814acd0563727f01620cb3345c72b54809f8b2fa2c8e594c07d` |
| `klassapp-handoff-2026-09-29/concepts/task-c/coverage-map.html` | `concepts/task-c/coverage-map.html` | `8b18cc464bbd752759f17fe15411e81e3604c2b181f7e42252f1129757b491ea` |
| `klassapp-handoff-2026-09-29/concepts/task-c/landing-background.html` | `concepts/task-c/landing-background.html` | `7b9e6a3c34c028a547bc52ef1ac4a800144efcb3451c75f0d598948ea33faef4` |
| `klassapp-handoff-2026-09-29/concepts/task-c/landing-motion.html` | `concepts/task-c/landing-motion.html` | `cf9f3853058ad621ffb72d86237f4db86ff060ee37dcce7d7eaa542538dbe3d6` |
| `klassapp-handoff-2026-09-29/concepts/task-c/role-lists.html` | `concepts/task-c/role-lists.html` | `bac8340598f7db3e1dd257333221049f93e07d9d86f1ae21c24dcfbe190ce934` |
| `klassapp-handoff-2026-09-29/concepts/toshi-orbit/index.html` | `concepts/toshi-orbit/index.html` | `39396b1263b24471822a2a1c10725704b4c6088701c07a62668d204a98d8bc62` |
| `klassapp-handoff-2026-09-29/concepts/toshi-tower/index.html` | `concepts/toshi-tower/index.html` | `5f54413837a82f13c9fa89c4b54566db487de3259986ed7fcf2c6bca8b4b8408` |
| `klassapp-handoff-2026-09-29/concepts/toshi-tower/v2.html` | `concepts/toshi-tower/v2.html` | `ca60c3b75a7aee248f6818a94f1ef0de104b78a2b1eec3b5c110f6c977800d7e` |
| `klassapp-handoff-2026-09-29/specs/A-handoff-app-resync.md` | `guidelines/handoff-2026-09-28-app-resync.md` | `1190d567d835426078fc6001185d780d3f50412e3325d6761250102994846b94` |
| `klassapp-handoff-2026-09-29/specs/B-copy-corrections-production.md` | `guidelines/copy-corrections-2026-09-28.md` | `43510f77d8192e644e438af2c4c37b676536a1a6d8a619515cab3b30b7f40ad7` |
| `klassapp-handoff-2026-09-29/specs/B-handoff-emails-public.md` | `guidelines/handoff-2026-09-28-emails-public.md` | `c2b307e9213d22ea126c49ba2f6e615521227a66835e4b7573323cffe5fb8002` |
| `klassapp-handoff-2026-09-29/specs/handoff-2026-09-27-toshi-orbit.md` | `guidelines/handoff-2026-09-27-toshi-orbit.md` | `25e39544335140f2c01232d3a38907ab67174abd2ae2a950bcfe5c432ddcf243` |
| `klassapp-handoff-2026-09-29/specs/handoff-2026-09-27-toshi-tower-v2.md` | `guidelines/handoff-2026-09-27-toshi-tower-v2.md` | `9001a8292be4d56e0c8c2319387434a1938577ff88afafce329de623cf1b2469` |
| `klassapp-handoff-2026-09-29/specs/landing-polish-audit.md` | `guidelines/landing-polish-audit.md` | `5d0ce04bde37076882bced20a247eb018589b5a4b1d55b3d7ad9fe90afe50189` |
| `klassapp-handoff-2026-09-29/styles.css` | `klassapp-handoff-2026-09-28/styles.css` | `a65fd73bfb32bb8650d9ff6878670831f4eb196c546f1680d6807a2b75c09cd5` |
| `klassapp-handoff-2026-09-29/styles/base.css` | `styles/base.css` | `125bdfdad2270fff32ac01fc115952f6d4e92fc5673578bb3a19a8a0e6fd4591` |
| `klassapp-handoff-2026-09-29/styles/classes.css` | `styles/classes.css` | `ea1477e75ba70ed2461824b3095091cd7c4dbc4c0165e78f59ca215eb6381f87` |
| `klassapp-handoff-2026-09-29/styles/controls-v2.css` | `styles/controls-v2.css` | `571fdcbababfc3f76b33aa85577810e8f9817a082832de43b6946083a1a4e30d` |
| `klassapp-handoff-2026-09-29/styles/feedback-v2.css` | `styles/feedback-v2.css` | `8d601f51341374fbcb70b4486795ebd1393120d4b26c8e0d709dfde2d7f11a5b` |
| `klassapp-handoff-2026-09-29/styles/tables-v2.css` | `styles/tables-v2.css` | `8078a65ccc15004a5cee477508e4b7d9438d61bbf5e3ca6cfc2919d0f20a13bd` |
| `klassapp-handoff-2026-09-29/tokens/colors.css` | `klassapp-handoff-2026-09-29-docs/design-system/tokens/colors.css` | `742097703302f1e0e9049fcc991e52baf759748900c0eb9e9bceb4f3eede4858` |
| `klassapp-handoff-2026-09-29/tokens/fonts.css` | `tokens/fonts.css` | `58022b3ada09b83f771c979a668e586a552da3dbae218b6b40749195e12b87cd` |
| `klassapp-handoff-2026-09-29/tokens/radii-shadows.css` | `tokens/radii-shadows.css` | `5f8a23aaa466a6ab13d218c819276770b4a188dc080fba28144d122d3095d2b1` |
| `klassapp-handoff-2026-09-29/tokens/spacing.css` | `klassapp-handoff-2026-09-29-docs/design-system/tokens/spacing.css` | `501e46a8142625b9d8397c5dddd45830db6271b7e1d0329a196573a98acc3e88` |
| `klassapp-handoff-2026-09-29/tokens/typography.css` | `tokens/typography.css` | `07eacc164c7369ec189dd2c9f173dceb90961fec4cb33f640304262b86a608d1` |

## `klassapp-handoff-2026-09-29-docs/` (56 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `klassapp-handoff-2026-09-29-docs/design-system/SKILL.md` | `assets/notes/SKILL.from-standalone.md` | `293c74712f1954c5ef65299b79cb124faed70577b2f7ce7682041fb4e9b0b504` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/README.md` | `assets/README.md` | `704b6c7b32a8251081bb4067d5e54f12e9f9b7755e9b3a5f447462b2cce86f93` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/google-drive.svg` | `assets/brand/google-drive.svg` | `ce17f3007b72c1ef6827c790b06cfdb4578815bfe00e3934d5733d14baa043c5` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/klassapp-horizontal-dark.svg` | `assets/brand/klassapp-horizontal-dark.svg` | `9f5c329f39420fb4f1b4faa8373bf442bbcb1474f486269f4d0cb58e6ec67e55` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/klassapp-horizontal-light.svg` | `assets/brand/klassapp-horizontal-light.svg` | `595ea52b1f056c371f09caee5e2a6e371ccf8339118beebc1e59ff818ff829b7` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/klassapp-horizontal-transparent.svg` | `assets/brand/klassapp-horizontal-transparent.svg` | `5b369dd849d810c4c32f17d47d135f0462197356dae740796d197c57b7c8439e` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/klassapp-icon-reversed.svg` | `assets/brand/klassapp-icon-reversed.svg` | `d8c39b55231701d323230b8e4a2724b4f2e980c60981dd1969f696928ea3bafb` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/klassapp-icon.svg` | `assets/brand/klassapp-icon.svg` | `aa8b5172ca4174e6be9796d3f91fc36eb8c588bff86741ba586d0c5bd6b53a04` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/klassapp-stacked-dark.svg` | `assets/brand/klassapp-stacked-dark.svg` | `38935d02f5583ef65fda773723234b1d05253027a64c7e0617821974a7882523` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/klassapp-stacked-light.svg` | `assets/brand/klassapp-stacked-light.svg` | `25eaac83e781f94b999de05c535dfa30dc9672e7aa41a0017f7dcf57ec26f3b0` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/klassapp-stacked.svg` | `assets/brand/klassapp-stacked.svg` | `2a7224d2d170b46ce5ae782fc4966c9b0e8d8838d8816182ae5c4581c3471a90` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/anthropic-mark.svg` | `assets/brand/models/anthropic-mark.svg` | `dcbdd69b2c31db2f09837146fb57445d35905287f760ee2cb77c357ebdb4f0d5` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/anthropic.svg` | `assets/brand/models/anthropic.svg` | `02133773e370c215e296071de80d8fc7ee321cfc01af4d02f5b421192350ad02` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/deepseek-mark.svg` | `assets/brand/models/deepseek-mark.svg` | `78f234d624fb7f25bf16c999e5be6f8a8ad075a4686e1a7f880204b40859e7af` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/deepseek.svg` | `assets/brand/models/deepseek.svg` | `aa9ee4932166d5c8d23c1c465096b7c32dc3d7faec2b8b43176300c6c3449521` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/google-gemini-mark.svg` | `assets/brand/models/google-gemini-mark.svg` | `5c0535339eb4f38103cddd1ba8c1e3b047ec9132f0e2fa6bc2e724b8770f1454` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/google-gemini.svg` | `assets/brand/models/google-gemini.svg` | `441d6818eb79b81b5bbba5b7dc1688170f53ea51ecce824419630f5b0b501231` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/moonshot-kimi-mark.svg` | `assets/brand/models/moonshot-kimi-mark.svg` | `3071b5c0510007c7107e1093111fdb8c5d10fc758a14b8dc24a2664fb6186961` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/moonshot-kimi.svg` | `assets/brand/models/moonshot-kimi.svg` | `420dea2efd9440144e993be106e7edfa0739f9095b5798fc5bdd63d574985371` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/openai-mark.svg` | `assets/brand/models/openai-mark.svg` | `7bb9891d6cb1679d5047a43d928936145869504564395a2b997b5482488798a9` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/openai.svg` | `assets/brand/models/openai.svg` | `c4d19174017e079238f16e0d1f918b6d8ab5820671d7cf1a0ddd7a1a1bc035e0` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/xai-grok-mark.svg` | `assets/brand/models/xai-grok-mark.svg` | `1832f304f6a477df69301be76bae55c99cf6d52bca19ac8cc965cdea1166bf82` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/xai-grok.svg` | `assets/brand/models/xai-grok.svg` | `e9b1ce431aa4f99880ddf79d49fda0d0538266b2aac5b8fc43c4027d30529734` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/zhipu-zai-mark.svg` | `assets/brand/models/zhipu-zai-mark.svg` | `f66db0447667741f195950cd75e34e3771b8724acab0695d675119b64effee78` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/models/zhipu-zai.svg` | `assets/brand/models/zhipu-zai.svg` | `7807e43c390b63c6fe5d2369d47a27287679c760add4eb8ae21c88a02cf7fe62` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/slack.svg` | `assets/brand/slack.svg` | `eddc7d8a655041d818ac8d30b824dc9c887ceb9fb4de7e025b8e537c8c079284` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/brand/whatsapp.svg` | `assets/brand/whatsapp.svg` | `190d756da31b68057cb9f60631d233dd1edffd1659bb80c92386cb3698ab8ae1` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/email/klassapp-logo-email-2x.png` | `assets/email/klassapp-logo-email-2x.png` | `fe5ccdd2b9389da7a8eeef63774ca1a320bf814087ca5ab41603f0542d846714` |
| `klassapp-handoff-2026-09-29-docs/design-system/assets/email/klassapp-logo-email-3x.png` | `assets/email/klassapp-logo-email-3x.png` | `88fbc208cfd95373682c94f59439818b2e222357e4d6739fce660ecb9f9f2b96` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/docs/blog/index.html` | `concepts/docs/blog/index.html` | `77ad27ff9b1dcd738b1ea923f5c9c4d6423315b1f32d61f16d6c6b261fb30196` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/docs/blog/screen.html` | `concepts/docs/blog/screen.html` | `330dea56778bcf2cffa7691623551bdd298979d89fcac77bfb97822a38a1c49e` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/docs/index.html` | `concepts/docs/index.html` | `087747fe81772ab6e95bef13897d7668e5476cea69a22ce925eb1111778633fc` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/docs/site.html` | `concepts/docs/site.html` | `83ec1540e3049d87f0b2ba697d0d16d5dbbcadbbf7a25be214810a62e7a6ac52` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/quickstart/admin.html` | `concepts/quickstart/admin.html` | `014efab50b3210811b27a784732b89b5dac402e22116525e96daa5f0882309e6` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/quickstart/doc-page.js` | `concepts/quickstart/doc-page.js` | `f52ae9c02fca7ab44c37f3ff363194fdf81caa20ae63e2fe1f518ed21133185e` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/quickstart/parent.html` | `concepts/quickstart/parent.html` | `b9fe95c0ff454ed2b9903b1cc28e5e2d4661e7cc7dadc447ec9889a1150788d1` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/quickstart/teacher.html` | `concepts/quickstart/teacher.html` | `389f1ed8d039fc3b8472beb75ccb3ea9068ba0aecb99e60a00cdaebd5ca4bee8` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/social/index.html` | `concepts/social/index.html` | `3dfcd8d0231d85b5de0791753e4cac9ec3c32190c3620ac04176ae0a65351c89` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/voice/index.html` | `concepts/voice/index.html` | `f9d53ef6ebce30b1244f096930050ce02316544c3a09e3a6825bbe843bfe690a` |
| `klassapp-handoff-2026-09-29-docs/design-system/concepts/whatsapp-howto/index.html` | `concepts/whatsapp-howto/index.html` | `9d7c8b037aabb974356bbcd5910897d48b5b2a41af7ea04571921e0a378d5101` |
| `klassapp-handoff-2026-09-29-docs/design-system/guidelines/docs-callouts.card.html` | `guidelines/docs-callouts.card.html` | `319b7283f65402d27399d8bc240abf7199d469ed36eb159a316c5ca68b44a9ca` |
| `klassapp-handoff-2026-09-29-docs/design-system/guidelines/docs-refs.card.html` | `guidelines/docs-refs.card.html` | `890160db2b5500d349be8f4a7d1990306b659f39b053fa16e51983bb05570b87` |
| `klassapp-handoff-2026-09-29-docs/design-system/guidelines/docs-steps-shot.card.html` | `guidelines/docs-steps-shot.card.html` | `6767ec780fc459873ac5053bc594dd74ad06adb10e0a8a7e4b18bbf5d2269557` |
| `klassapp-handoff-2026-09-29-docs/design-system/styles/base.css` | `styles/base.css` | `125bdfdad2270fff32ac01fc115952f6d4e92fc5673578bb3a19a8a0e6fd4591` |
| `klassapp-handoff-2026-09-29-docs/design-system/styles/classes.css` | `styles/classes.css` | `ea1477e75ba70ed2461824b3095091cd7c4dbc4c0165e78f59ca215eb6381f87` |
| `klassapp-handoff-2026-09-29-docs/design-system/styles/controls-v2.css` | `styles/controls-v2.css` | `571fdcbababfc3f76b33aa85577810e8f9817a082832de43b6946083a1a4e30d` |
| `klassapp-handoff-2026-09-29-docs/design-system/styles/docs.css` | `styles/docs.css` | `24d6a8a36d25de47e40f70716147767eab02453a234aa0cd74f65c81b8e5261d` |
| `klassapp-handoff-2026-09-29-docs/design-system/styles/feedback-v2.css` | `styles/feedback-v2.css` | `8d601f51341374fbcb70b4486795ebd1393120d4b26c8e0d709dfde2d7f11a5b` |
| `klassapp-handoff-2026-09-29-docs/design-system/styles/tables-v2.css` | `styles/tables-v2.css` | `8078a65ccc15004a5cee477508e4b7d9438d61bbf5e3ca6cfc2919d0f20a13bd` |
| `klassapp-handoff-2026-09-29-docs/design-system/templates/pitch-deck/PitchDeck.dc.html` | `templates/pitch-deck/PitchDeck.dc.html` | `f6226eea86888f2a760c7fa916546fb594635503cad892b12b734034405c1668` |
| `klassapp-handoff-2026-09-29-docs/design-system/templates/pitch-deck/deck-stage.js` | `templates/pitch-deck/deck-stage.js` | `f3d3d0a662c08eefb5a8757a6da3139572485f4be32ac33785c5047061926a8a` |
| `klassapp-handoff-2026-09-29-docs/design-system/templates/pitch-deck/ds-base.js` | `templates/formal-document/ds-base.js` | `2c57557645f75a899745332a97a98c886196a2e4aaa9e64b23f6f943d1ba5182` |
| `klassapp-handoff-2026-09-29-docs/design-system/templates/pitch-deck/support.js` | `templates/formal-document/support.js` | `8fe7df74405f3c55f49b7249c74ea1397e65d07dea2b1bd3b4a489bec2e28cbe` |
| `klassapp-handoff-2026-09-29-docs/design-system/tokens/fonts.css` | `tokens/fonts.css` | `58022b3ada09b83f771c979a668e586a552da3dbae218b6b40749195e12b87cd` |
| `klassapp-handoff-2026-09-29-docs/design-system/tokens/radii-shadows.css` | `tokens/radii-shadows.css` | `5f8a23aaa466a6ab13d218c819276770b4a188dc080fba28144d122d3095d2b1` |
| `klassapp-handoff-2026-09-29-docs/design-system/tokens/typography.css` | `tokens/typography.css` | `07eacc164c7369ec189dd2c9f173dceb90961fec4cb33f640304262b86a608d1` |

## `klassapp-handoff-2026-09-30-avatar/` (1 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `klassapp-handoff-2026-09-30-avatar/HANDOFF.md` | `guidelines/handoff-2026-09-30-avatar-initials.md` | `8ee13119b105121f840934588c66d287f5c0ca4656b856fd222a60ceb90fabe6` |

## `klassapp-handoff-2026-09-30-profiles/` (17 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `klassapp-handoff-2026-09-30-profiles/ICONS-HANDOFF.md` | `guidelines/handoff-2026-10-01-icons.md` | `0ea787069e1e7f222ec0366449c70f2fe0a4b8581105d57026af0740d4920d8e` |
| `klassapp-handoff-2026-09-30-profiles/assets/klassapp-horizontal-light.svg` | `assets/brand/klassapp-horizontal-light.svg` | `595ea52b1f056c371f09caee5e2a6e371ccf8339118beebc1e59ff818ff829b7` |
| `klassapp-handoff-2026-09-30-profiles/assets/klassapp-icon.svg` | `assets/brand/klassapp-icon.svg` | `aa8b5172ca4174e6be9796d3f91fc36eb8c588bff86741ba586d0c5bd6b53a04` |
| `klassapp-handoff-2026-09-30-profiles/assets/klassapp-logo-email-2x.png` | `assets/email/klassapp-logo-email-2x.png` | `fe5ccdd2b9389da7a8eeef63774ca1a320bf814087ca5ab41603f0542d846714` |
| `klassapp-handoff-2026-09-30-profiles/assets/whatsapp.svg` | `assets/brand/whatsapp.svg` | `190d756da31b68057cb9f60631d233dd1edffd1659bb80c92386cb3698ab8ae1` |
| `klassapp-handoff-2026-09-30-profiles/avatar-initials-spec.md` | `guidelines/handoff-2026-09-30-avatar-initials.md` | `8ee13119b105121f840934588c66d287f5c0ca4656b856fd222a60ceb90fabe6` |
| `klassapp-handoff-2026-09-30-profiles/design-system/styles.css` | `klassapp-handoff-2026-09-29-docs/design-system/styles.css` | `72413dce9a64464cb18c29d99dd014a7127e01607ba2c88ac1b50f2c9b539407` |
| `klassapp-handoff-2026-09-30-profiles/design-system/styles/base.css` | `styles/base.css` | `125bdfdad2270fff32ac01fc115952f6d4e92fc5673578bb3a19a8a0e6fd4591` |
| `klassapp-handoff-2026-09-30-profiles/design-system/styles/classes.css` | `styles/classes.css` | `ea1477e75ba70ed2461824b3095091cd7c4dbc4c0165e78f59ca215eb6381f87` |
| `klassapp-handoff-2026-09-30-profiles/design-system/styles/controls-v2.css` | `styles/controls-v2.css` | `571fdcbababfc3f76b33aa85577810e8f9817a082832de43b6946083a1a4e30d` |
| `klassapp-handoff-2026-09-30-profiles/design-system/styles/feedback-v2.css` | `styles/feedback-v2.css` | `8d601f51341374fbcb70b4486795ebd1393120d4b26c8e0d709dfde2d7f11a5b` |
| `klassapp-handoff-2026-09-30-profiles/design-system/styles/tables-v2.css` | `styles/tables-v2.css` | `8078a65ccc15004a5cee477508e4b7d9438d61bbf5e3ca6cfc2919d0f20a13bd` |
| `klassapp-handoff-2026-09-30-profiles/design-system/tokens/colors.css` | `tokens/colors.css` | `4d6574339b5d2e2f81105a4f18322406188060dbf3177f4b9a35ffb6562c222c` |
| `klassapp-handoff-2026-09-30-profiles/design-system/tokens/fonts.css` | `tokens/fonts.css` | `58022b3ada09b83f771c979a668e586a552da3dbae218b6b40749195e12b87cd` |
| `klassapp-handoff-2026-09-30-profiles/design-system/tokens/radii-shadows.css` | `tokens/radii-shadows.css` | `5f8a23aaa466a6ab13d218c819276770b4a188dc080fba28144d122d3095d2b1` |
| `klassapp-handoff-2026-09-30-profiles/design-system/tokens/spacing.css` | `klassapp-handoff-2026-09-29-docs/design-system/tokens/spacing.css` | `501e46a8142625b9d8397c5dddd45830db6271b7e1d0329a196573a98acc3e88` |
| `klassapp-handoff-2026-09-30-profiles/design-system/tokens/typography.css` | `tokens/typography.css` | `07eacc164c7369ec189dd2c9f173dceb90961fec4cb33f640304262b86a608d1` |

## `klassapp-handoff-2026-10-01-documents/` (17 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `klassapp-handoff-2026-10-01-documents/HANDOFF.md` | `guidelines/handoff-2026-10-01-formal-documents.md` | `bf3d37c4ef9d8172db49f359f755814b4518af0c3d44d3084581f996d546eb18` |
| `klassapp-handoff-2026-10-01-documents/design-system/styles.css` | `klassapp-handoff-2026-09-29-docs/design-system/styles.css` | `72413dce9a64464cb18c29d99dd014a7127e01607ba2c88ac1b50f2c9b539407` |
| `klassapp-handoff-2026-10-01-documents/design-system/styles/base.css` | `styles/base.css` | `125bdfdad2270fff32ac01fc115952f6d4e92fc5673578bb3a19a8a0e6fd4591` |
| `klassapp-handoff-2026-10-01-documents/design-system/styles/classes.css` | `styles/classes.css` | `ea1477e75ba70ed2461824b3095091cd7c4dbc4c0165e78f59ca215eb6381f87` |
| `klassapp-handoff-2026-10-01-documents/design-system/styles/controls-v2.css` | `styles/controls-v2.css` | `571fdcbababfc3f76b33aa85577810e8f9817a082832de43b6946083a1a4e30d` |
| `klassapp-handoff-2026-10-01-documents/design-system/styles/feedback-v2.css` | `styles/feedback-v2.css` | `8d601f51341374fbcb70b4486795ebd1393120d4b26c8e0d709dfde2d7f11a5b` |
| `klassapp-handoff-2026-10-01-documents/design-system/styles/tables-v2.css` | `styles/tables-v2.css` | `8078a65ccc15004a5cee477508e4b7d9438d61bbf5e3ca6cfc2919d0f20a13bd` |
| `klassapp-handoff-2026-10-01-documents/design-system/tokens/colors.css` | `tokens/colors.css` | `4d6574339b5d2e2f81105a4f18322406188060dbf3177f4b9a35ffb6562c222c` |
| `klassapp-handoff-2026-10-01-documents/design-system/tokens/fonts.css` | `tokens/fonts.css` | `58022b3ada09b83f771c979a668e586a552da3dbae218b6b40749195e12b87cd` |
| `klassapp-handoff-2026-10-01-documents/design-system/tokens/radii-shadows.css` | `tokens/radii-shadows.css` | `5f8a23aaa466a6ab13d218c819276770b4a188dc080fba28144d122d3095d2b1` |
| `klassapp-handoff-2026-10-01-documents/design-system/tokens/spacing.css` | `klassapp-handoff-2026-09-29-docs/design-system/tokens/spacing.css` | `501e46a8142625b9d8397c5dddd45830db6271b7e1d0329a196573a98acc3e88` |
| `klassapp-handoff-2026-10-01-documents/design-system/tokens/typography.css` | `tokens/typography.css` | `07eacc164c7369ec189dd2c9f173dceb90961fec4cb33f640304262b86a608d1` |
| `klassapp-handoff-2026-10-01-documents/template/assets/klassapp-horizontal-light.svg` | `assets/brand/klassapp-horizontal-light.svg` | `595ea52b1f056c371f09caee5e2a6e371ccf8339118beebc1e59ff818ff829b7` |
| `klassapp-handoff-2026-10-01-documents/template/assets/klassapp-icon.svg` | `assets/brand/klassapp-icon.svg` | `aa8b5172ca4174e6be9796d3f91fc36eb8c588bff86741ba586d0c5bd6b53a04` |
| `klassapp-handoff-2026-10-01-documents/template/assets/klassapp-stacked-light.svg` | `assets/brand/klassapp-stacked-light.svg` | `25eaac83e781f94b999de05c535dfa30dc9672e7aa41a0017f7dcf57ec26f3b0` |
| `klassapp-handoff-2026-10-01-documents/template/doc-page.js` | `concepts/quickstart/doc-page.js` | `f52ae9c02fca7ab44c37f3ff363194fdf81caa20ae63e2fe1f518ed21133185e` |
| `klassapp-handoff-2026-10-01-documents/template/support.js` | `templates/formal-document/support.js` | `8fe7df74405f3c55f49b7249c74ea1397e65d07dea2b1bd3b4a489bec2e28cbe` |

## `klassapp-handoff-2026-10-08-admin-mvp/` (21 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `klassapp-handoff-2026-10-08-admin-mvp/HANDOFF.md` | `guidelines/handoff-2026-10-08-admin-mvp-combined.md` | `cfba7a69bdb642f1cb2ac5a9ce2cc81868d7700002f56cd24f7092cd01fb19b7` |
| `klassapp-handoff-2026-10-08-admin-mvp/concept/batch2.html` | `concepts/admin-mvp/batch2.html` | `a4e3a2526e0c2b6722a5492e9e335b838dbbeea85e1cf20a28877f0458f60caa` |
| `klassapp-handoff-2026-10-08-admin-mvp/concept/data.js` | `concepts/admin-mvp/data.js` | `b10615874675b9ff7683455033dc4782b7edfce9052d58fed188735f9d82fa73` |
| `klassapp-handoff-2026-10-08-admin-mvp/concept/index.html` | `concepts/admin-mvp/index.html` | `7e1d5e4f6a45a03b87562088828b267f4e14eabddaa87ede7b7866b94d7367f7` |
| `klassapp-handoff-2026-10-08-admin-mvp/concept/screens-b.js` | `concepts/admin-mvp/screens-b.js` | `49fddadf8c33385056858c5d1c9cc4111a822fc82a7e3927cd10139e68bfd29f` |
| `klassapp-handoff-2026-10-08-admin-mvp/concept/screens-c.js` | `concepts/admin-mvp/screens-c.js` | `c968c8b51c53d82171c6ca3200e6a3c150cbe2cf1720e0dcccc1f2689a243f99` |
| `klassapp-handoff-2026-10-08-admin-mvp/concept/screens-d.js` | `concepts/admin-mvp/screens-d.js` | `70c008690bef7f7a24764fcc5f3b8e37485960e4693eb773a4eeb5b8ea5b231a` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/assets/brand/klassapp-horizontal-light.svg` | `assets/brand/klassapp-horizontal-light.svg` | `595ea52b1f056c371f09caee5e2a6e371ccf8339118beebc1e59ff818ff829b7` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/assets/brand/klassapp-icon.svg` | `assets/brand/klassapp-icon.svg` | `aa8b5172ca4174e6be9796d3f91fc36eb8c588bff86741ba586d0c5bd6b53a04` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/styles.css` | `klassapp-handoff-2026-09-29-docs/design-system/styles.css` | `72413dce9a64464cb18c29d99dd014a7127e01607ba2c88ac1b50f2c9b539407` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/styles/base.css` | `styles/base.css` | `125bdfdad2270fff32ac01fc115952f6d4e92fc5673578bb3a19a8a0e6fd4591` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/styles/classes.css` | `styles/classes.css` | `ea1477e75ba70ed2461824b3095091cd7c4dbc4c0165e78f59ca215eb6381f87` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/styles/controls-v2.css` | `styles/controls-v2.css` | `571fdcbababfc3f76b33aa85577810e8f9817a082832de43b6946083a1a4e30d` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/styles/docs.css` | `styles/docs.css` | `24d6a8a36d25de47e40f70716147767eab02453a234aa0cd74f65c81b8e5261d` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/styles/feedback-v2.css` | `styles/feedback-v2.css` | `8d601f51341374fbcb70b4486795ebd1393120d4b26c8e0d709dfde2d7f11a5b` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/styles/tables-v2.css` | `styles/tables-v2.css` | `8078a65ccc15004a5cee477508e4b7d9438d61bbf5e3ca6cfc2919d0f20a13bd` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/tokens/colors.css` | `tokens/colors.css` | `4d6574339b5d2e2f81105a4f18322406188060dbf3177f4b9a35ffb6562c222c` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/tokens/fonts.css` | `tokens/fonts.css` | `58022b3ada09b83f771c979a668e586a552da3dbae218b6b40749195e12b87cd` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/tokens/radii-shadows.css` | `tokens/radii-shadows.css` | `5f8a23aaa466a6ab13d218c819276770b4a188dc080fba28144d122d3095d2b1` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/tokens/spacing.css` | `klassapp-handoff-2026-09-29-docs/design-system/tokens/spacing.css` | `501e46a8142625b9d8397c5dddd45830db6271b7e1d0329a196573a98acc3e88` |
| `klassapp-handoff-2026-10-08-admin-mvp/design-system/tokens/typography.css` | `tokens/typography.css` | `07eacc164c7369ec189dd2c9f173dceb90961fec4cb33f640304262b86a608d1` |

## `klassapp-handoff-2026-10-08-toshi-mobile/` (16 files)

| Removed path | Copy that stays | SHA-256 |
|---|---|---|
| `klassapp-handoff-2026-10-08-toshi-mobile/HANDOFF.md` | `guidelines/handoff-2026-10-08-toshi-mobile.md` | `0dcfe5b223ad23477423eacf46a0d26e5c25facfe8bddb84e214210afbbb1475` |
| `klassapp-handoff-2026-10-08-toshi-mobile/concept/index.html` | `concepts/toshi-mobile/index.html` | `5e710e3068e178ef7695cfd29769ad36ee2763c6365df904a006f6f10372d3ec` |
| `klassapp-handoff-2026-10-08-toshi-mobile/concept/measure.html` | `concepts/toshi-mobile/measure.html` | `2fd1a68ee37c0e4014acf587e31b6cd3387de905832f2abe2ebd8ceb35874a61` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/assets/brand/klassapp-icon.svg` | `assets/brand/klassapp-icon.svg` | `aa8b5172ca4174e6be9796d3f91fc36eb8c588bff86741ba586d0c5bd6b53a04` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/styles.css` | `klassapp-handoff-2026-09-29-docs/design-system/styles.css` | `72413dce9a64464cb18c29d99dd014a7127e01607ba2c88ac1b50f2c9b539407` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/styles/base.css` | `styles/base.css` | `125bdfdad2270fff32ac01fc115952f6d4e92fc5673578bb3a19a8a0e6fd4591` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/styles/classes.css` | `styles/classes.css` | `ea1477e75ba70ed2461824b3095091cd7c4dbc4c0165e78f59ca215eb6381f87` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/styles/controls-v2.css` | `styles/controls-v2.css` | `571fdcbababfc3f76b33aa85577810e8f9817a082832de43b6946083a1a4e30d` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/styles/docs.css` | `styles/docs.css` | `24d6a8a36d25de47e40f70716147767eab02453a234aa0cd74f65c81b8e5261d` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/styles/feedback-v2.css` | `styles/feedback-v2.css` | `8d601f51341374fbcb70b4486795ebd1393120d4b26c8e0d709dfde2d7f11a5b` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/styles/tables-v2.css` | `styles/tables-v2.css` | `8078a65ccc15004a5cee477508e4b7d9438d61bbf5e3ca6cfc2919d0f20a13bd` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/tokens/colors.css` | `tokens/colors.css` | `4d6574339b5d2e2f81105a4f18322406188060dbf3177f4b9a35ffb6562c222c` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/tokens/fonts.css` | `tokens/fonts.css` | `58022b3ada09b83f771c979a668e586a552da3dbae218b6b40749195e12b87cd` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/tokens/radii-shadows.css` | `tokens/radii-shadows.css` | `5f8a23aaa466a6ab13d218c819276770b4a188dc080fba28144d122d3095d2b1` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/tokens/spacing.css` | `tokens/spacing.css` | `01ba3a492139b404d0d0505fd9792c32f55369eb5c0bb1d0f498adeb8231d3ff` |
| `klassapp-handoff-2026-10-08-toshi-mobile/design-system/tokens/typography.css` | `tokens/typography.css` | `07eacc164c7369ec189dd2c9f173dceb90961fec4cb33f640304262b86a608d1` |
