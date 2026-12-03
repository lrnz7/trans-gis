import Alpine from 'alpinejs';
import { atlas } from './gis/map-engine';

Alpine.data('atlas', atlas);
Alpine.start();
