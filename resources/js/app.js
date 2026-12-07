import 'flowbite';
import * as tus from 'tus-js-client';

// Exposed for the Alpine uploader in the lesson editor. Bunny TUS credentials
// are fetched per request and never stored here.
window.CresciasTus = tus;
