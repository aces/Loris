import React, {ReactNode, useState, useRef, useLayoutEffect} from 'react';
import {useTranslation} from 'react-i18next';
import Button from 'jsx/Button';
import Tooltip from 'jsx/Tooltip';
import {Icon} from './icons';

const STEP = 16;

/**
 * The width a panel starts at and the least it can be dragged to, by its
 * size
 */
const WIDTHS = {
  narrow: {start: 280, min: 240},
  normal: {start: 380, min: 320},
  wide: {start: 520, min: 320},
};

/**
 * Reads a width saved in this browser, if there is one
 *
 * @param key - the saved width's key
 * @param fallback - the width when none is saved
 * @param min - the least width the panel can have
 */
function savedWidth(key: string, fallback: number, min: number): number {
  try {
    const saved = Number(window.localStorage.getItem(key));
    return saved >= min ? saved : fallback;
  } catch (e) {
    return fallback;
  }
}

/**
 * The panel that slides over the right side of a table's rows, holding one
 * record or a form. Its left edge can be dragged, or moved with the arrow
 * keys, to make it wider or narrower; the width is kept in this browser.
 *
 * @param props - React props
 * @param props.label - names the panel for assistive technology
 * @param props.title - shown in the panel's head
 * @param props.actions - the record's actions, shown beside its title. As a
 *                        function, it is told when the title needs the
 *                        room, so its main action can fold into a menu.
 * @param props.tools - controls shown before the close button
 * @param props.hide - names the close button when the panel only hides,
 *                     keeping what it holds; it then shows a chevron
 *                     toward the window's edge rather than a cross
 * @param props.size - narrow for a column of controls, such as filters,
 *                     or wide for a form
 * @param props.leaving - whether the panel is sliding out
 * @param props.onLeft - called once it has slid out
 * @param props.onClose - closes the panel
 * @param props.children - the panel's content
 */
function SidePanel(props: {
  label: string,
  title: ReactNode,
  actions?: ReactNode | ((folded: boolean) => ReactNode),
  tools?: ReactNode,
  hide?: string,
  size?: 'narrow' | 'wide',
  leaving?: boolean,
  onLeft?: () => void,
  onClose: () => void,
  children: ReactNode,
}) {
  const {t} = useTranslation(['loris']);
  const size = props.size || 'normal';
  const {start, min} = WIDTHS[size];
  const key = 'loris-side-panel-width'
    + (size === 'normal' ? '' : '-' + size);
  const [width, setWidth] = useState(() => savedWidth(key, start, min));
  const panel = useRef<HTMLElement>(null);
  const head = useRef<HTMLDivElement>(null);

  // The title comes first: when it would be cut short, the main action
  // folds into the actions menu, and comes back once there is room for it.
  const foldable = typeof props.actions === 'function';
  const [folded, setFolded] = useState(false);
  const mainWidth = useRef(0);
  /**
   * Folds or unfolds the main action to fit the title
   */
  const fit = () => {
    const title = head.current?.querySelector<HTMLElement>('.rt-record-title');
    const next = title?.nextElementSibling;
    if (!foldable || !head.current || !title || !next) {
      return;
    }
    const main = head.current.querySelector<HTMLElement>('.rt-record-main');
    const cut = title.scrollWidth > title.clientWidth;
    if (main) {
      const gap = parseFloat(getComputedStyle(main.parentElement as Element)
        .columnGap) || 0;
      mainWidth.current = main.getBoundingClientRect().width + gap;
      setFolded(cut);
      return;
    }
    const gap = parseFloat(getComputedStyle(head.current).columnGap) || 0;
    const spare = next.getBoundingClientRect().left
      - title.getBoundingClientRect().right - gap;
    setFolded(cut || spare < mainWidth.current);
  };
  useLayoutEffect(fit);
  useLayoutEffect(() => {
    if (!foldable || !head.current) {
      return;
    }
    const observer = new ResizeObserver(fit);
    observer.observe(head.current);
    return () => observer.disconnect();
  }, [foldable]);

  // The space beside the panel learns its width, so content can keep clear
  // of it.
  useLayoutEffect(() => {
    const parent = panel.current?.parentElement;
    parent?.style.setProperty('--rt-panel-width', width + 'px');
    return () => {
      parent?.style.removeProperty('--rt-panel-width');
    };
  }, [width]);

  /**
   * Sets the width within its bounds and keeps it
   *
   * @param next - the width wanted
   */
  const resize = (next: number) => {
    const room = panel.current?.parentElement?.clientWidth || next;
    const bounded = Math.round(
      Math.max(min, Math.min(next, room * 0.8))
    );
    setWidth(bounded);
    try {
      window.localStorage.setItem(key, String(bounded));
    } catch (e) {
      // Without storage the width lasts until the page is left.
    }
  };

  /**
   * Follows the pointer while the edge is dragged
   *
   * @param e - the press on the edge
   */
  const drag = (e: React.PointerEvent) => {
    e.preventDefault();
    const right = panel.current?.getBoundingClientRect().right || 0;
    const target = e.currentTarget;
    target.setPointerCapture(e.pointerId);
    /**
     * Resizes to the pointer
     *
     * @param move - the pointer's move
     */
    const follow = (move: PointerEvent) => resize(right - move.clientX);
    /**
     * Stops following the pointer
     */
    const stop = () => {
      target.removeEventListener('pointermove', follow as EventListener);
      target.removeEventListener('pointerup', stop);
    };
    target.addEventListener('pointermove', follow as EventListener);
    target.addEventListener('pointerup', stop);
  };

  return (
    <aside
      ref={panel}
      className={'rt-record' + (size === 'normal' ? '' : ' rt-record-' + size)
        + (props.leaving ? ' rt-record-leaving' : '')}
      style={{width}}
      aria-label={props.label}
      onAnimationEnd={(e) => {
        if (props.leaving && e.target === e.currentTarget) {
          props.onLeft?.();
        }
      }}
    >
      <div
        className="rt-record-resize"
        role="separator"
        aria-orientation="vertical"
        aria-label={t('Resize panel')}
        aria-valuenow={width}
        aria-valuemin={min}
        tabIndex={0}
        onPointerDown={drag}
        onKeyDown={(e) => {
          if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
            e.preventDefault();
            resize(width + (e.key === 'ArrowLeft' ? STEP : -STEP));
          }
        }}
      />
      <div className="rt-record-body">
        <div className="rt-record-head" ref={head}>
          <h3 className="rt-record-title">{props.title}</h3>
          {props.actions && (
            <div className="rt-record-head-actions">
              {typeof props.actions === 'function'
                ? props.actions(folded)
                : props.actions}
            </div>
          )}
          {props.tools}
          <Tooltip content={props.hide || t('Close')} placement="bottom">
            <Button
              display="quiet"
              aria-label={props.hide || t('Close')}
              onClick={props.onClose}
            >
              <Icon name={props.hide ? 'collapse' : 'close'} />
            </Button>
          </Tooltip>
        </div>
        {props.children}
      </div>
    </aside>
  );
}

export default SidePanel;
