import React from 'react';
import PropTypes from 'prop-types';

/**
 * Step component used in Stepper.
 *
 * @description the text & circular key for a step.
 * @param {object} props - React Component properties
 * @return {JSX} - React markup for the component
 */
const Step = (props) => {
  const styles = {
    step: {
      width: props.width,
      padding: '0 0 2px 0',
      position: 'relative',
      display: 'table-cell',
      WebkitUserSelect: 'none',
      userSelect: 'none',
    },
    circle: {
      default: {
        width: 32,
        height: 32,
        color: '#fff',
        padding: '2px',
        margin: '0 auto',
        display: 'block',
        cursor: 'pointer',
        textAlign: 'center',
        borderRadius: '50%',
        backgroundColor: '#E0E0E0',
      },
      active: {
        color: '#fff',
        backgroundColor: '#4e8fde',
      },
    },
    title: {
      default: {
        fontSize: 16,
        color: 'black',
        display: 'block',
        fontWeight: '300',
        cursor: 'pointer',
        margin: '8px 0 0 0',
        textAlign: 'center',
      },
      active: {
        color: 'black',
      },
    },
    stepline: {
      left: props.index === 0 ? {} : {
        left: '0',
        top: '16px',
        right: '50%',
        height: '1px',
        zIndex: '-1',
        position: 'absolute',
        borderTopWidth: '1px',
        borderTopStyle: 'solid',
        borderTopColor: '#c6c6c6',
      },
      right: props.index === props.length - 1 ? {} : {
        right: '0',
        left: '50%',
        top: '16px',
        zIndex: '-1',
        height: '1px',
        marginLeft: '20px',
        position: 'absolute',
        borderTopWidth: '1px',
        borderTopStyle: 'solid',
        borderTopColor: '#c6c6c6',
      },
      active: {
        borderTopColor: '#4e8fde',
      },
    },
  };
  const styleCircle = {
    ...styles.circle.default,
    ...(props.active ? styles.circle.active : {}),
    ...(props.highlightSteps && props.index <= props.activeIndex
      ? styles.circle.active
      : {}),
  };
  const styleTitleText = {
    ...styles.title.default,
    ...(props.active
      ? styles.title.active
      : {}),
  };
  const contentStepCircle = (
    <span style={{lineHeight: '30px', color: '#fff'}}>
      {props.index + 1}
    </span>
  );
  const styleLineLeft = {
    ...styles.stepline.left,
    ...(props.highlightSteps && props.index <= props.activeIndex
      ? styles.stepline.active
      : {}),
  };
  const styleLineRight = {
    ...styles.stepline.right,
    ...(props.highlightSteps && props.index < props.activeIndex
      ? styles.stepline.active
      : {}),
  };

  return (
    <div style={styles.step}>
      <div style={styleCircle}
        onClick={props.onClick}>
        {contentStepCircle}
        <div style={styleLineLeft}/>
        <div style={styleLineRight}/>
      </div>
      <div style={styleTitleText}
        onClick={props.onClick}>
        {props.title}
      </div>
    </div>
  );
};
Step.propTypes = {
  id: PropTypes.string,
  title: PropTypes.string,
  optional: PropTypes.bool,
  onClick: PropTypes.func,
  active: PropTypes.bool,
  highlightSteps: PropTypes.bool,
  width: PropTypes.number,
  index: PropTypes.number,
  length: PropTypes.number,
  activeIndex: PropTypes.number,
};

/**
 * Stepper component.
 *
 * @description guides the user with steps to complete a task.
 * @param {object} props - React Component properties
 * @param {number} props.activeStep
 * @param {boolean} props.highlightSteps
 * @param {boolean} props.visible
 * @return {JSX} - React markup for the component
 */
const Stepper = ({
  activeStep = 0,
  highlightSteps = false,
  visible = true,
  ...props
}) => {
  return (
    <div className={'stepperContainer'} style={(visible
      ? null
      : {opacity: 0, position: 'absolute', right: '9999px'}
    )}>
      <div className={'stepper'}>
        { props.steps.map((step, index) => (
          <Step
            key={index}
            index={index}
            length={props.steps.length}
            width={100 / props.steps.length}
            title={step.title}
            onClick={step.onClick}
            active={index === activeStep}
            activeIndex={activeStep}
            highlightSteps={highlightSteps}
          />
        ))}
      </div>
    </div>
  );
};
Stepper.propTypes = {
  steps: PropTypes.array,
  activeStep: PropTypes.number,
  highlightSteps: PropTypes.bool,
  visible: PropTypes.bool,
};

const StepperPanel = (props) => {
  return (
    <div id={props.TabId}
      className={props.active ? 'tab-pane active' : 'tab-pane'}>
      {props.content}
    </div>
  );
};
StepperPanel.propTypes = {
  TabId: PropTypes.string,
  active: PropTypes.bool,
  content: PropTypes.element,
};

/**
 * ProgressBar component.
 *
 * @description ProgressBar used for DQT loading status
 * and showing or hiding the Stepper component.
 * @param {object} props - React Component properties
 * @param {boolean} props.visible
 * @param {number} props.percentage
 * @param {string} props.message
 * @return {JSX} - React markup for the component
 */
const ProgressBar = ({
  visible = true,
  percentage = 0,
  message = '',
}) => {
  return visible ? (
    <div className={'progressBar'}>
      <div className={'progressBarContainer'}>
        <label className={'progress-bar-loading-text'}>
          {message}
        </label>
        <progress value={percentage} max='100'>
          {percentage}%
        </progress>
      </div>
    </div>
  ) : null;
};
ProgressBar.propTypes = {
  message: PropTypes.string,
  visible: PropTypes.bool,
  percentage: PropTypes.number,
};

export {
  Stepper,
  StepperPanel,
  ProgressBar,
};
