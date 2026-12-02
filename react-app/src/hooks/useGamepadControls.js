import { useEffect } from 'react';

const FOCUSABLE = 'button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])';

// Native browser Gamepad API support: D-pad/left stick navigates, A activates,
// B goes back, and LB/RB move focus between the main navigation tabs.
export default function useGamepadControls() {
  useEffect(() => {
    let frame = 0;
    let previous = [];
    let lastDirectionAt = 0;
    let lastTabAt = 0;

    const visibleControls = () => Array.from(document.querySelectorAll(FOCUSABLE)).filter((node) => {
      const rect = node.getBoundingClientRect();
      return rect.width > 0 && rect.height > 0 && !node.closest('[aria-hidden="true"]');
    });

    const moveFocus = (direction) => {
      const controls = visibleControls();
      if (!controls.length) return;
      const current = controls.indexOf(document.activeElement);
      const next = current < 0 ? 0 : (current + direction + controls.length) % controls.length;
      controls[next].focus({ preventScroll: false });
    };

    const pressBack = () => {
      const close = document.querySelector('.petgame-item-confirmation .petgame-location-confirmation-back, .petgame-item-close, .petgame-voucher-overlay .petgame-item-buy, .petgame-points-modal-close');
      if (close) close.click();
      else if (document.activeElement instanceof HTMLElement) document.activeElement.blur();
    };

    const tick = (time) => {
      const pad = Array.from(navigator.getGamepads?.() || []).find(Boolean);
      if (pad) {
        const pressed = (index) => Boolean(pad.buttons[index]?.pressed);
        const justPressed = (index) => pressed(index) && !previous[index];
        const x = Number(pad.axes?.[0] || 0);
        const y = Number(pad.axes?.[1] || 0);
        const up = pressed(12) || y < -0.55;
        const down = pressed(13) || y > 0.55;
        const left = pressed(14) || x < -0.55;
        const right = pressed(15) || x > 0.55;
        const direction = up || left ? -1 : down || right ? 1 : 0;
        if (direction && (time - lastDirectionAt > 190 || !previous.direction)) {
          moveFocus(direction);
          lastDirectionAt = time;
        }
        if (justPressed(0)) {
          if (document.activeElement instanceof HTMLElement && document.activeElement !== document.body) document.activeElement.click();
          else visibleControls()[0]?.focus();
        }
        if (justPressed(1)) pressBack();
        if ((justPressed(4) || justPressed(5)) && time - lastTabAt > 250) {
          const tabs = Array.from(document.querySelectorAll('.petgame-bottom-nav button'));
          if (tabs.length) {
            const current = tabs.indexOf(document.activeElement);
            tabs[(current + (justPressed(5) ? 1 : -1) + tabs.length) % tabs.length].focus();
          }
          lastTabAt = time;
        }
        previous = pad.buttons.map((button) => button.pressed);
        previous.direction = direction;
      } else {
        previous = [];
      }
      frame = window.requestAnimationFrame(tick);
    };

    frame = window.requestAnimationFrame(tick);
    return () => window.cancelAnimationFrame(frame);
  }, []);
}
