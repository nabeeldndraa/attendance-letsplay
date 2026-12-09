import { zzfx } from 'zzfx';

let audioContext;
let backgroundMusic;
let backgroundMusicUrl;
const soundFiles = new Map();
const zzfxCuePlayback = new Map();
const ZZFX_CUES = {
  select: [
    [0.12,, 600, 0.001, 0.01, 0.032, 1, 1.65, 1],
    [0.12,, 635, 0.001, 0.01, 0.032, 1, 1.65, -1],
    [0.12,, 575, 0.001, 0.01, 0.032, 1, 1.65, 2],
  ],
  toggle: [
    [0.12,, 510, 0.001, 0.012, 0.038, 1, 1.6, -2],
    [0.12,, 545, 0.001, 0.012, 0.038, 1, 1.6, 2],
  ],
  save: [
    [0.15,, 640, 0.001, 0.018, 0.052, 1, 1.7, 3],
    [0.15,, 680, 0.001, 0.018, 0.052, 1, 1.7, -2],
    [0.15,, 610, 0.001, 0.018, 0.052, 1, 1.7, 2],
  ],
  'leaderboard-switch': [
    [0.12,, 535, 0.001, 0.012, 0.036, 1, 1.6, 2],
    [0.12,, 570, 0.001, 0.012, 0.036, 1, 1.6, -2],
  ],
  'customize-tab': [
    [0.1,, 460, 0.001, 0.01, 0.03, 1, 1.6, -2],
    [0.1,, 490, 0.001, 0.01, 0.03, 1, 1.6, 1],
    [0.1,, 440, 0.001, 0.01, 0.03, 1, 1.6, 2],
  ],
  'customize-option': [
    [0.12,, 660, 0.001, 0.012, 0.034, 1, 1.7, 2],
    [0.12,, 695, 0.001, 0.012, 0.034, 1, 1.7, -2],
    [0.12,, 630, 0.001, 0.012, 0.034, 1, 1.7, 1],
  ],
  'board-trail': [
    [0.1,, 400, 0.001, 0.01, 0.03, 1, 1.55, 1],
    [0.1,, 425, 0.001, 0.01, 0.03, 1, 1.55, -1],
    [0.1,, 380, 0.001, 0.01, 0.03, 1, 1.55, 2],
  ],
};

export function readSoundPreference() {
  return window.localStorage.getItem('petgame-sound') !== 'off';
}

function getAudioContext() {
  const AudioContextClass = window.AudioContext || window.webkitAudioContext;
  if (!AudioContextClass) return null;
  if (!audioContext) audioContext = new AudioContextClass();
  if (audioContext.state === 'suspended') audioContext.resume();
  return audioContext;
}

function tone(context, frequency, start, duration, type = 'sine', peak = 0.045) {
  const oscillator = context.createOscillator();
  const gain = context.createGain();
  oscillator.type = type;
  oscillator.frequency.setValueAtTime(frequency, start);
  gain.gain.setValueAtTime(0.0001, start);
  gain.gain.exponentialRampToValueAtTime(peak, start + 0.025);
  gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
  oscillator.connect(gain);
  gain.connect(context.destination);
  oscillator.start(start);
  oscillator.stop(start + duration + 0.02);
}

function impact(context, start, peak = 0.2) {
  const oscillator = context.createOscillator();
  const gain = context.createGain();
  oscillator.type = 'sine';
  oscillator.frequency.setValueAtTime(105, start);
  oscillator.frequency.exponentialRampToValueAtTime(48, start + 0.19);
  gain.gain.setValueAtTime(0.0001, start);
  gain.gain.exponentialRampToValueAtTime(peak, start + 0.008);
  gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.24);
  oscillator.connect(gain);
  gain.connect(context.destination);
  oscillator.start(start);
  oscillator.stop(start + 0.26);
}

export function playSoundCue(cue, enabled) {
  if (!enabled) return;
  const soundUrl = window.petgameConfig?.assets?.sounds?.[cue];
  if (typeof soundUrl === 'string' && soundUrl.trim()) {
    let template = soundFiles.get(cue);
    const resolvedUrl = new URL(soundUrl, window.location.href).href;
    if (!template || template.src !== resolvedUrl) {
      template = new Audio(resolvedUrl);
      soundFiles.set(cue, template);
    }
    const sound = template.cloneNode();
    sound.currentTime = 0;
    sound.play().catch((error) => {
      console.warn(`[petgame] Could not play the "${cue}" sound asset.`, error);
    });
    return;
  }

  const zzfxParams = ZZFX_CUES[cue];
  if (zzfxParams) {
    const now = Date.now();
    const previous = zzfxCuePlayback.get(cue) || { nextVariant: 0, lastPlayedAt: 0 };
    if (now - previous.lastPlayedAt < 110) return;
    const params = zzfxParams[previous.nextVariant % zzfxParams.length];
    zzfxCuePlayback.set(cue, {
      nextVariant: previous.nextVariant + 1,
      lastPlayedAt: now,
    });
    try {
      zzfx(...params);
    } catch (error) {
      console.warn(`[petgame] Could not play the "${cue}" ZZFX cue.`, error);
    }
    return;
  }

  const context = getAudioContext();
  if (!context) return;
  const now = context.currentTime;

  if (cue === 'points-count-up') {
    // Ascending notes align with the points popup's eased number count-up.
    tone(context, 392, now, 0.13, 'triangle', 0.032);
    tone(context, 523.25, now + 0.10, 0.14, 'triangle', 0.036);
    tone(context, 659.25, now + 0.20, 0.15, 'triangle', 0.040);
    tone(context, 783.99, now + 0.31, 0.22, 'sine', 0.044);
  } else if (cue === 'card-start') {
    impact(context, now, 0.22);
    tone(context, 280, now, 0.09, 'triangle', 0.025);
    tone(context, 390, now + 0.09, 0.1, 'triangle', 0.035);
    tone(context, 540, now + 0.2, 0.16, 'triangle', 0.045);
  } else if (cue === 'card-reveal') {
    impact(context, now, 0.26);
    tone(context, 523.25, now, 0.22, 'sine', 0.055);
    tone(context, 659.25, now + 0.075, 0.26, 'sine', 0.05);
    tone(context, 783.99, now + 0.15, 0.32, 'sine', 0.045);
  } else if (cue === 'card-reveal-quote') {
    tone(context, 523.25, now, 0.18, 'triangle', 0.04);
    tone(context, 659.25, now + 0.1, 0.24, 'sine', 0.035);
  } else if (cue === 'card-reveal-bonus') {
    impact(context, now, 0.3);
    tone(context, 523.25, now, 0.16, 'triangle', 0.055);
    tone(context, 659.25, now + 0.08, 0.18, 'triangle', 0.06);
    tone(context, 783.99, now + 0.16, 0.22, 'sine', 0.065);
    tone(context, 1046.5, now + 0.27, 0.34, 'sine', 0.055);
  } else if (cue === 'card-reveal-tribute') {
    impact(context, now, 0.24);
    tone(context, 392, now, 0.28, 'sine', 0.04);
    tone(context, 523.25, now + 0.18, 0.32, 'sine', 0.045);
    tone(context, 659.25, now + 0.38, 0.48, 'sine', 0.04);
  } else if (cue === 'care') {
    impact(context, now, 0.14);
    tone(context, 440, now, 0.1, 'triangle', 0.035);
    tone(context, 587.33, now + 0.075, 0.14, 'triangle', 0.04);
  } else if (cue === 'select') {
    tone(context, 480, now, 0.07, 'sine', 0.03);
  } else if (cue === 'toggle') {
    tone(context, 660, now, 0.07, 'sine', 0.03);
    tone(context, 880, now + 0.055, 0.11, 'sine', 0.035);
  } else if (cue === 'save') {
    tone(context, 523.25, now, 0.1, 'sine', 0.04);
    tone(context, 698.46, now + 0.08, 0.18, 'sine', 0.04);
  } else if (cue === 'rank-pop') {
    impact(context, now, 0.17);
    tone(context, 680, now, 0.065, 'triangle', 0.05);
    tone(context, 960, now + 0.025, 0.11, 'sine', 0.035);
  } else if (cue === 'checkin-complete') {
    impact(context, now, 0.18);
    tone(context, 523.25, now + 0.035, 0.13, 'triangle', 0.05);
    tone(context, 783.99, now + 0.11, 0.2, 'sine', 0.045);
  } else if (cue === 'intro') {
    impact(context, now, 0.2);
    tone(context, 392, now + 0.025, 0.12, 'triangle', 0.04);
    tone(context, 523.25, now + 0.12, 0.13, 'triangle', 0.05);
    tone(context, 783.99, now + 0.22, 0.23, 'sine', 0.045);
  } else if (cue === 'confirm') {
    impact(context, now, 0.12);
    tone(context, 587.33, now + 0.025, 0.1, 'triangle', 0.04);
  } else if (cue === 'navigation' || cue === 'drawer' || cue === 'tab' || cue === 'points-focus') {
    tone(context, cue === 'navigation' ? 460 : 520, now, 0.06, 'sine', 0.025);
  }
}

export function setBackgroundMusicEnabled(enabled) {
  const musicUrl = window.petgameConfig?.assets?.backgroundMusic;
  if (!musicUrl) {
    backgroundMusic?.pause();
    return;
  }

  if (!backgroundMusic || backgroundMusicUrl !== musicUrl) {
    backgroundMusic?.pause();
    backgroundMusic = new Audio(musicUrl);
    backgroundMusicUrl = musicUrl;
    backgroundMusic.loop = true;
    backgroundMusic.volume = 0.22;
  }

  if (enabled) {
    backgroundMusic.play().catch((error) => {
      console.warn('[petgame] Could not play the background music asset.', error);
    });
  } else {
    backgroundMusic.pause();
  }
}
