import React, {
  forwardRef, useImperativeHandle, useRef, useState,
} from 'react';
import {useTranslation} from 'react-i18next';
import {useFieldControl} from 'jsx/form/Field';
import FieldOutline from 'jsx/form/FieldOutline';
import './TextInput.css';

type TextInputProps = Omit<
  React.ComponentPropsWithoutRef<'input'>,
  'value' | 'onChange' | 'onBlur' | 'type'
> & {
  // The current text
  value: string;
  // Called with the new text
  onChange: (value: string) => void;
  // Called with the text when the input loses focus
  onBlur?: (value: string) => void;
  // Whether the input holds an invalid value
  invalid?: boolean;
  // Names the input inside its border, and rises onto the top edge once it
  // holds text or has focus
  label?: string;
  // Shows a magnifier while empty and a clear control once it holds text
  search?: boolean;
  // Shows the clear control once it holds text, without the magnifier
  clearable?: boolean;
};

/**
 * Single line text input React component
 * Takes any input attribute. Inside a Field, it takes its id, required,
 * disabled and invalid state from the Field. Once it holds text, its border
 * stays in the primary colour. A className goes on the wrapper around the
 * input and its affordances.
 */
const TextInput = forwardRef<HTMLInputElement, TextInputProps>(
  function TextInput(
    {
      value, onChange, onBlur, invalid, label, search, clearable,
      placeholder, className, onFocus, ...props
    },
    ref,
  ) {
    const {t} = useTranslation('loris');
    const control = useFieldControl({...props, invalid});
    const input = useRef<HTMLInputElement>(null);
    useImperativeHandle(ref, () => input.current as HTMLInputElement);
    const [focused, setFocused] = useState(false);
    const filled = value !== '';
    const raised = filled || focused;
    const marked = filled && !control.disabled;

    let affordance = null;
    if (filled && (search || clearable) && !props.readOnly) {
      affordance = (
        <button
          type="button"
          className="loris-text-input-clear"
          disabled={control.disabled}
          aria-label={t('Clear')}
          onClick={() => {
            onChange('');
            input.current?.focus();
          }}
        >
          <span className="glyphicon glyphicon-remove" aria-hidden="true" />
        </button>
      );
    } else if (search) {
      affordance = (
        <span className="loris-text-input-icon" aria-hidden="true">
          <span className="glyphicon glyphicon-search" />
        </span>
      );
    }

    const classes = ['loris-text-input'];
    if (marked) {
      classes.push('filled');
    }
    if (affordance) {
      classes.push('with-affordance');
    }
    if (className) {
      classes.push(className);
    }

    return (
      <div className={classes.join(' ')}>
        {label && (
          <>
            <FieldOutline
              label={label}
              raised={raised}
              focused={focused}
              filled={marked}
              invalid={!!control['aria-invalid']}
            />
            <span
              className={'loris-field-label'
                + (raised ? ' raised' : '')
                + (focused ? ' focused' : '')}
            >
              {label}
            </span>
          </>
        )}
        <input
          {...props}
          {...control}
          ref={input}
          type="text"
          className="loris-text-input-field"
          value={value}
          aria-label={props['aria-label'] ?? label}
          placeholder={label && !raised ? '' : placeholder}
          onChange={(e) => onChange(e.target.value)}
          onFocus={(e) => {
            setFocused(true);
            onFocus?.(e);
          }}
          onBlur={(e) => {
            setFocused(false);
            onBlur?.(e.target.value);
          }}
        />
        {affordance}
      </div>
    );
  }
);

export default TextInput;
