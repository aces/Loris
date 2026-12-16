# Design System

The colours, spacing, border radii and fonts used across LORIS are CSS custom
properties in [`htdocs/css/tokens.css`](../../../htdocs/css/tokens.css), which
the page layouts load.

Each of these properties is a token: a named value that a component refers to
rather than writing out the value itself. The value is set once, in
`tokens.css`, and every component that uses the token picks it up from there.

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
orange, brown, yellow, green, teal, blue, purple and pink). A scale is one colour
in five shades, called steps, from `--<scale>-1`, the lightest, to `--<scale>-5`,
the darkest.

![The scales in tokens.css](../../images/palette.svg)

The roles name what a colour means, such as `--primary`, `--danger` or
`--state-selected`, and each one points at a step of a scale. Components use a role
for anything with a meaning: an action, an error, a selected row. Colours that only
tell categories apart, such as one tag per project, use the hues directly. Brand,
amber and sky are used only through their roles.

New colours are added to `tokens.css`.

### Steps

A step is a position on a scale, and each position has the same job on every
scale: step 1 of red and step 1 of blue are both pale backgrounds.

| Step | Used for |
|---|---|
| 1 | Backgrounds of notices and tags |
| 2 | Rows that are selected, active or open |
| 3 | Tag outlines, decorative borders, chart marks on a dark background |
| 4 | Icons, filled buttons, field borders, chart marks on a light background |
| 5 | Coloured text, pressed states, a second chart series in the same hue |

### Roles

A component uses a role such as `--danger` instead of a particular red.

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

A state is a condition a row or control is in, such as being pointed at,
chosen or opened. Each state has its own background token, which a row in that
state takes.

| State | Token | Meaning |
|---|---|---|
| Hover | `--state-hover` | The pointer is over the element |
| Selected | `--state-selected` | The element has been chosen |
| Active | `--state-active` | The row is waiting for an action |
| Open | `--state-open` | The row's panel is showing |

A selected, active or open row also has a bar along its edge, in the state's
`-solid` token.

A disabled control uses `--text-disabled` and `aria-disabled`, and its tooltip says
why it is disabled.

## Fonts

The font family tokens separate ordinary text from values that are read
character by character.

`--font-family` is the operating system's interface font, used for ordinary
text. `--font-family-mono` is for identifiers someone might copy or type out,
such as PSCIDs, visit labels and file paths.

## Motion

When motion is used in LORIS, it is short, with gentle easing as elements arrive
or leave. It is used sparingly, to help a user follow a change on the page, such
as a panel opening or closing or a component growing or shrinking, so that the
page doesn't jump. Motion is turned off when the operating system is set to
reduce motion.

## Dialogs and notices

A message to the user is displayed in one of three places, depending on what it
needs from them. A question that must be answered before an action happens is
asked in a confirmation dialog, with `ConfirmDialog` or `openConfirm()` from
[`jsx/Modal.tsx`](../../../jsx/Modal.tsx). An error in a form is displayed in
the form, next to its field, or above the Save button of a `FormModal` when its
`onSubmit` rejects with an `Error`. A success, or an error outside a form, is
displayed in a toast at the bottom of the page, with `toast` from
[`jsx/Toast.tsx`](../../../jsx/Toast.tsx).

The title of a confirmation dialog is the question, and its confirm button is
labelled with the action. For example, the `dataquery` module asks before
removing every filter:

```tsx
openConfirm({
  title: t('Remove all filters?', {ns: 'dataquery'}),
  children: t('This will remove all currently selected filters',
    {ns: 'dataquery'}),
  confirmLabel: t('Remove all filters', {ns: 'dataquery'}),
  danger: true,
}).then((confirmed) => {
  if (confirmed) {
    props.setQuery(new QueryGroup('and'));
  }
});
```

## Where styles go

A style lives next to the code it styles, and `tokens.css` holds only what
components share.

| What | Where |
|---|---|
| Values shared by more than one component | `htdocs/css/tokens.css` |
| A component's own styling | Inline styles, or a CSS file next to the component |
| A module's own stylesheets | `modules/<module>/css/` |
| Anything with a `:hover`, `:focus` or `:disabled` state | A CSS file |

Components take their styling from the tokens, not from Bootstrap classes.
