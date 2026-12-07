import React, {forwardRef} from 'react';
import './Button.css';

type ButtonProps = React.ComponentPropsWithoutRef<'button'> & {
  display?: 'primary' | 'secondary' | 'quiet' | 'danger';
};

/**
 * Button React component
 * A control that performs an action, in one of four displays: primary for the
 * action being encouraged, secondary for an ordinary one, quiet for one drawn
 * as text, and danger for one that destroys something. Takes any button
 * attribute; its type is "button" unless given, and a className is added after
 * the display's classes.
 */
const Button = forwardRef<HTMLButtonElement, ButtonProps>(
  function Button(
    {display = 'primary', type = 'button', className, ...props},
    ref,
  ) {
    return (
      <button
        {...props}
        ref={ref}
        type={type}
        className={'loris-button ' + display
          + (className ? ' ' + className : '')}
      />
    );
  }
);

export default Button;
