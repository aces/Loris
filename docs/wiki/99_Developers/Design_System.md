# Design System

The colours, spacing, border radii and fonts used across LORIS are CSS custom
properties in [`htdocs/css/tokens.css`](../../../htdocs/css/tokens.css), which
the page layouts load.

```css
.notice {
    background: var(--info-fill);
    border: 1px solid var(--info-border);
    border-radius: var(--radius);
    padding: var(--space-md);
}
```

## Colours

Colours come in two layers.

The scales are the palette: the brand navy, amber, sky, grey and the hues (red,
orange, brown, yellow, green, teal, blue, purple and pink). Each scale has five
steps, from `--<scale>-1`, the lightest, to `--<scale>-5`, the darkest.

![The scales in tokens.css](../../images/palette.svg)

The roles name what a colour means, such as `--primary`, `--danger` or
`--state-selected`, and each one points at a step of a scale. Components use a role
for anything with a meaning: an action, an error, a selected row. Colours that only
tell categories apart, such as one tag per project, use the hues directly. Brand,
amber and sky are used only through their roles.

A colour the palette lacks is proposed as a change to `tokens.css`.

### Steps

| Step | Used for |
|---|---|
| 1 | Backgrounds of notices and tags |
| 2 | Rows that are selected, active or open |
| 3 | Tag outlines, decorative borders, chart marks on a dark background |
| 4 | Icons, filled buttons, field borders, chart marks on a light background |
| 5 | Coloured text, pressed states, a second chart series in the same hue |

### Roles

| Role | Scale |
|---|---|
| `primary` | Brand |
| `info` | Sky |
| `warning` | Amber |
| `success` | Green |
| `danger` | Red |

Each role has the same tokens: `--<role>-fill` is step 1, `--<role>` and
`--<role>-border` are step 4, and `--<role>-strong` is step 5. Text and border
roles (`--text`, `--border` and their variants) are mostly grey steps.

## States

| State | Token | Meaning |
|---|---|---|
| Hover | `--state-hover` | The pointer is over the element |
| Selected | `--state-selected` | The element has been chosen |
| Active | `--state-active` | The row is waiting for an action |
| Open | `--state-open` | The row's panel is showing |

A selected, active or open row also has a bar along its edge, in the state's
`-solid` token. Buttons have no selected state: on hover, the border and label
change colour.

A disabled control uses `--text-disabled` and `aria-disabled`, and its tooltip says
why it is disabled.

## Controls

Buttons, text inputs and toggles are React components that draw themselves from the
tokens. `Form.js`'s `ButtonElement`, `CTA`, `TextboxElement` and `CheckboxElement`
render them inside the form layout; outside a form they are used directly.

| Component | Use |
|---|---|
| `jsx/Button.tsx` | `display="primary"` for the action a page encourages, `secondary` for an ordinary one, `quiet` for one drawn as text beside another, `danger` for one that destroys something |
| `jsx/form/TextInput.tsx` | A single line of text. `search` adds a magnifier while it is empty and a clear control once it is not |
| `jsx/form/Toggle.tsx` | `display="switch"` for a setting that takes effect when it changes, `checkbox` for a choice submitted with a form |

A field holding a value keeps its border in `--field-border-filled`, the colour of a
focused field, so a form shows which fields are filled.

## Motion

`--duration-fast` and `--ease` time a small change in place, such as a field's label
rising or a toggle's handle moving. Under `prefers-reduced-motion: reduce`, the
transition is turned off and the change happens at once.

## Fonts

`--font-family` is the operating system's interface font, used for all text.
`--font-family-mono` is for identifiers someone might copy or type out, such as
PSCIDs, visit labels and file paths.

## Where styles go

| What | Where |
|---|---|
| Values shared by more than one component | `htdocs/css/tokens.css` |
| A component's own styling | Inline styles, or a CSS file next to the component |
| A module's own stylesheets | `modules/<module>/css/` |
| Anything with a `:hover`, `:focus` or `:disabled` state | A CSS file |

Components take their styling from the tokens, not from Bootstrap classes.
