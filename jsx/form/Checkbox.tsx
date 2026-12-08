import React, {forwardRef} from 'react';
import {useFieldControl} from 'jsx/form/Field';
import './Checkbox.css';

type CheckboxProps = Omit<
  React.ComponentPropsWithoutRef<'input'>,
  'checked' | 'onChange' | 'type'
> & {
  // Whether the box is checked
  checked: boolean;
  // Callback to call with the new checked state
  onChange: (checked: boolean) => void;
  // The label to be displayed beside the box
  label?: React.ReactNode;
  // Whether the box has an invalid value
  invalid?: boolean;
};

/**
 * Checkbox React component
 *
 * Inside a Field, it takes its id, required, disabled and invalid state from
 * the Field. A className is added to the label around the box.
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
