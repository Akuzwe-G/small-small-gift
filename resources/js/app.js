import Alpine from 'alpinejs';
import { createJourney } from './story-player';

Alpine.data('giftJourney', createJourney);
window.Alpine = Alpine;
Alpine.start();
