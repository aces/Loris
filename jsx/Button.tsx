import React, {forwardRef} from 'react';
import './Button.css';

type ButtonProps = React.ComponentPropsWithoutRef<'button'> & {
  // How the button is displayed, `primary` by default
  display?: 'primary' | 'secondary' | 'quiet' | 'danger';
};

/**
 * Button React component
 *
 * The primary display is for the main action on the page, and danger for an
 * action that deletes something. Quiet and danger buttons are displayed as
 * text. Its type is `button` by default.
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
