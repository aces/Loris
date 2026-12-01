import React, {forwardRef} from 'react';
import {useFieldControl} from 'jsx/form/Field';
import './Toggle.css';

type ToggleProps = Omit<
  React.ComponentPropsWithoutRef<'input'>,
  'checked' | 'onChange' | 'type' | 'role'
> & {
  // Whether the boolean is on
  checked: boolean;
  // Called with the new state
  onChange: (checked: boolean) => void;
  // "switch" (the default) or "checkbox"
  display?: 'switch' | 'checkbox';
  // Text shown beside the control
  label?: React.ReactNode;
  // Whether the control holds an invalid value
  invalid?: boolean;
};

/**
 * Toggle React component
 * A boolean, drawn as a switch or as a checkbox. A switch takes effect when it
 * changes and is announced as a switch. A checkbox is one of several values
 * chosen, and takes effect on submit. Takes any checkbox attribute. Inside a
 * Field, it takes its id, required, disabled and invalid state from the Field.
 */
const Toggle = forwardRef<HTMLInputElement, ToggleProps>(
  function Toggle(
    {checked, onChange, display, label, invalid, className, ...props},
    ref,
  ) {
    const control = useFieldControl({...props, invalid});
    const asSwitch = display !== 'checkbox';
    const classes = ['loris-toggle', asSwitch ? 'as-switch' : 'as-checkbox'];
    if (control.disabled) {
      classes.push('disabled');
    }
    if (className) {
      classes.push(className);
    }
    return (
      <label className={classes.join(' ')}>
        <input
          {...props}
          {...control}
          ref={ref}
          type="checkbox"
          role={asSwitch ? 'switch' : undefined}
          checked={checked}
          onChange={(e) => onChange(e.target.checked)}
        />
        {asSwitch && (
          <span className="loris-toggle-track" aria-hidden="true">
            <span className="loris-toggle-thumb" />
          </span>
        )}
        {label && <span>{label}</span>}
      </label>
    );
  }
);

export default Toggle;
