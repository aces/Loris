import React, {forwardRef} from 'react';
import './Button.css';

type ButtonProps = Omit<
  React.ComponentPropsWithoutRef<'button'>,
  'type'
> & {
  // "primary" (the default), "secondary", "quiet" or "danger"
  display?: 'primary' | 'secondary' | 'quiet' | 'danger';
  // The button's type, "button" by default
  type?: 'button' | 'submit' | 'reset';
};

/**
 * Button React component
 * A control that performs an action, in one of four displays: primary for the
 * action being encouraged, secondary for an ordinary one, quiet for one drawn
 * as text, and danger for one that destroys something. Takes any button
 * attribute; a className is added after the display's classes.
 */
const Button = forwardRef<HTMLButtonElement, ButtonProps>(
  function Button({display, type, className, ...props}, ref) {
    return (
      <button
        {...props}
        ref={ref}
        type={type || 'button'}
        className={'loris-button ' + (display || 'primary')
          + (className ? ' ' + className : '')}
      />
    );
  }
);

export default Button;
