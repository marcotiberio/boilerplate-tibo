# Block: Accordion (FAQ)

Label, title and description, then question/answer panels. Panels are closed by default; opening one closes the others (Alpine.js, markup in `templates/partials/_accordion.twig`, styles in `assets/styles/_sections.scss`). Section theme and topo decoration as in the other section components.

"FAQ structured data" (on by default) prints FAQPage JSON-LD from the panels. Turn it off when a page has more than one accordion, or when the panels aren't questions.

Older Text Editor blocks with the "Accordion" display style still render, and `wp cbf migrate-accordions` converts them to this block.
