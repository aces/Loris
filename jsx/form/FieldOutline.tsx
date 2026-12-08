import React from 'react';
import './FieldOutline.css';

type FieldOutlineProps = {
  // The label, used to size the gap in the top edge
  label: string;
  // Whether the label is on the top edge
  raised: boolean;
  // Whether the control has focus or is open
  focused?: boolean;
  // Whether the control has a value
  filled?: boolean;
  // Whether the control has an invalid value
  invalid?: boolean;
};

/**
 * Field outline React component
 *
 * Border for a control with its label inside, as in TextInput. The control
 * renders the label with the loris-field-label class and hides its own border.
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
