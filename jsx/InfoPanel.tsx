import {ReactElement, ReactNode} from 'react';
import Icon from 'jsx/Icon';

/**
 * Display a message in an information panel.
 *
 * @param props - React props
 * @returns - the InfoPanel
 */
function InfoPanel(props: {children: ReactNode}): ReactElement {
  return (
    <div className="alert alert-info"
      style={{
        backgroundColor: '#BEDFFF',
        color: 'black',
        display: 'flex',
        flexBasis: 'row',
        flexWrap: 'nowrap',
      }}>
      <div style={{
        alignSelf: 'center',
        padding: '1em',
      }}>
        <i style={
          {'color': '#BEDFFF', '--icon-fill': 'blue'} as React.CSSProperties
        }>
          <Icon name="info" size={24} filled />
        </i>
      </div>
      <div style={{
        paddingLeft: '1em',
        alignSelf: 'center',
      }}>{props.children}</div>
    </div>
  );
}

export default InfoPanel;
