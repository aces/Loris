# Design System

The colours, spacing, border radii and fonts used across LORIS are CSS custom
properties in [`htdocs/css/tokens.css`](../../../htdocs/css/tokens.css), which
the page layouts load.

```css
.thing {
    background: var(--primary-fill);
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
tell categories apart, such as one tag per project, use the hues directly. Amber
and sky are for warnings and information.

Colours missing from the palette are added to `tokens.css`.

### Steps

| Step | Used for |
|---|---|
| 1 | Backgrounds of notices and tags |
| 2 | Rows that are selected, active or open |
| 3 | Tag outlines, decorative borders, chart marks on a dark background |
| 4 | Icons, filled buttons, field borders, chart marks on a light background |
| 5 | Coloured text, pressed states, a second chart series in the same hue |

A tag is step 1 with a step 3 outline and step 5 text. A notice is step 1 with a
step 4 border and a step 5 heading.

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

## Fonts

`--font-family` is the operating system's interface font, used for all text.
`--font-family-mono` is for identifiers someone might copy or type out, such as
PSCIDs, visit labels and file paths.

## Where styles go

| What | Where |
|---|---|
| Values shared by more than one component | `htdocs/css/tokens.css` |
| A component's own styling | A CSS file next to the component, imported by it |
| A module's own layout | `modules/<module>/css/`, imported by the module's JSX |
| Anything with a `:hover`, `:focus` or `:disabled` state | A CSS file |
| Values calculated at runtime | An inline style |

Components take their styling from the tokens, not from Bootstrap classes.
