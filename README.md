# Sci Titles for FreshRSS

Publishers such as ScienceDirect put markup in article titles, which FreshRSS
stores escaped, so titles show up as `CO&lt;sub&gt;2&lt;/sub&gt;` or a wall of
`<math xmlns:mml=...>`. This extension renders them properly at display time:

- bare `<sub>`, `<sup>`, `<em>`, `<i>`, `<b>`, `<strong>` (no attributes);
- MathML (`<math>…</math>`), rebuilt through an element/attribute whitelist
  and shown with the browser's native MathML rendering;
- ScienceDirect bond glyph images (`entities/sbnd`, `dbnd`, `tbnd`, arrows…)
  as text characters (`–`, `=`, `≡`, `→`…).

Anything else stays escaped, so feeds cannot inject markup through titles.
The stored titles are not modified; disabling the extension reverts the
display. Only the web UI is affected: API clients (Google Reader, Fever) get
the raw titles.

## Install

Copy this directory into your FreshRSS `extensions/` directory (for the
linuxserver/freshrss image: `/config/www/freshrss/extensions/`), keeping the
`xExtension-` name, then enable it under **Settings → Extensions**.

```sh
cd /path/to/FreshRSS/extensions
git clone https://github.com/prmthsilbnd/xExtension-SciTitles.git
```

Tested with FreshRSS 1.31.
