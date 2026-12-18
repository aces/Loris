import React from 'react';
import icons, {IconName} from './icons';
import '../htdocs/css/icons.css';

/**
 * An icon from the Lucide set, 16, 20 or 24 pixels square. Without a label
 * it is hidden from assistive technology; with one it is read as an image.
 *
 * @param props - React props
 * @param props.name - which icon
 * @param props.size - width and height in pixels, 16 by default
 * @param props.label - text read by assistive technology
 * @param props.filled - fill the icon's shape with the text colour
 * @param props.spin - rotate the icon continuously
 * @param props.className - more classes for the icon
 * @returns - The icon
 */
function Icon(props: {
  name: IconName,
  size?: 16 | 20 | 24,
  label?: string,
  filled?: boolean,
  spin?: boolean,
  className?: string,
}) {
  const Glyph = icons[props.name];
  const classes = ['loris-icon'];
  if (props.size && props.size !== 16) {
    classes.push('loris-icon-' + props.size);
  }
  if (props.filled) {
    classes.push('loris-icon-filled');
  }
  if (props.spin) {
    classes.push('loris-icon-spin');
  }
  if (props.className) {
    classes.push(props.className);
  }
  const a11y = props.label
    ? {'role': 'img', 'aria-label': props.label}
    : {'aria-hidden': true};
  return (
    <Glyph className={classes.join(' ')} focusable="false" {...a11y} />
  );
}

export type {IconName};
export default Icon;
