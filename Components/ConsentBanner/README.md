# ConsentBanner

Cookie/consent bar rendered on every page from `templates/_document.twig`. Nothing from outside the site loads until the visitor opts in.

- Categories: `necessary` (always on) and `external` (YouTube, Vimeo, Mailchimp). Accept and reject have equal weight; nothing is pre-ticked.
- The choice is stored in the first-party cookie `cbf_consent` (version, date, categories) for 180 days. Raising *Consent Version* in Global Options asks everyone again.
- "Cookie-Einstellungen" in the footer reopens the banner (`cbf-consent-open` window event).
- Gate any third-party HTML with `templates/partials/_consent-embed.twig` (`html`, `service`, `category`). Its markup sits in a `<template>` and is inserted by Alpine only after consent. Embeds pasted into WYSIWYG fields never load: those fields go through `wp_kses_post`, which strips iframes.
- The Events Calendar's Google Maps embed is switched off here.
- Alpine logic: `consent.js`, registered in `assets/main.js` before `Alpine.start()`.

Adding analytics later: add a `statistics` category to the banner (`x-data="consentBanner([...])"` and a checkbox), then load the tag in a listener for `cbf-consent-updated` when `hasConsent('statistics')` is true, and on page load.
