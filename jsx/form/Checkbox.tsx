import React, {forwardRef} from 'react';
import {useFieldControl} from 'jsx/form/Field';
import './Checkbox.css';

type CheckboxProps = Omit<
  React.ComponentPropsWithoutRef<'input'>,
  'checked' | 'onChange' | 'type'
> & {
  // Whether the box is ticked
  checked: boolean;
  // Called with the new state
  onChange: (checked: boolean) => void;
  // Text shown beside the box
  label?: React.ReactNode;
  // Whether the box holds an invalid value
  invalid?: boolean;
};

/**
 * Checkbox React component
 * A yes or no, shown as a box beside its label. Takes any checkbox
 * attribute. Inside a Field, it takes its id, required, disabled and invalid
 * state from the Field.
 */
const Checkbox = forwardRef<HTMLInputElement, CheckboxProps>(
  function Checkbox(
    {checked, onChange, label, invalid, className, ...props},
    ref,
  ) {
    const control = useFieldControl({...props, invalid});
    const classes = [
      'loris-checkbox', control.disabled && 'disabled', className,
    ];
    return (
      <label className={classes.filter(Boolean).join(' ')}>
        <input
          {...props}
          {...control}
          ref={ref}
          type="checkbox"
          checked={checked}
          onChange={(e) => onChange(e.target.checked)}
        />
        {label && <span>{label}</span>}
      </label>
    );
  }
);

export default Checkbox;
