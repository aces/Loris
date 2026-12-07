import React from 'react';
import './FieldOutline.css';

type FieldOutlineProps = {
  // The label the border leaves a gap for
  label: string;
  // Whether the label has risen onto the top edge
  raised: boolean;
  // Whether the control has focus or is open
  focused?: boolean;
  // Whether the control holds a value
  filled?: boolean;
  // Whether the control holds an invalid value
  invalid?: boolean;
};

/**
 * Field outline React component
 * The border of a field whose label sits inside it. Once the label rises onto
 * the top edge, the border leaves a gap for it. The control draws the label
 * itself, with the loris-field-label class, and gives up its own border.
 *
 * @param props The props of the component
 * @returns The corresponding React element
 */
function FieldOutline(props: FieldOutlineProps) {
  const classes = ['loris-field-outline'];
  if (props.focused) {
    classes.push('focused');
  } else if (props.filled) {
    classes.push('filled');
  }
  if (props.invalid) {
    classes.push('invalid');
  }
  return (
    <fieldset className={classes.join(' ')} aria-hidden="true">
      <legend className={props.raised ? '' : 'closed'}>
        <span>{props.label}</span>
      </legend>
    </fieldset>
  );
}

export default FieldOutline;
