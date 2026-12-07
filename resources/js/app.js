import './bootstrap';
import './viewport';

import { startAlpine } from './alpine';
import * as Turbo from '@hotwired/turbo';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

flatpickr.localize(Indonesian);
window.flatpickr = flatpickr;

window.Turbo = Turbo;
Turbo.config.forms.mode = 'optin';
startAlpine();
