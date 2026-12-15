import { operate } from './pdfOperations.js';
import { friendlyError } from './pdfFiles.js';

self.onmessage = async ({data}) => {
    try {
        const result = await operate(data, (done,total) => self.postMessage({done,total}));
        self.postMessage({result});
    } catch (error) {
        self.postMessage({error:friendlyError(error)});
    }
};
