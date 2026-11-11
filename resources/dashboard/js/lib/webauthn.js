import * as webauthnJson from '@github/webauthn-json';

export const webauthn = {
    supported() {
        return webauthnJson.supported();
    },
    async create(options) {
        return await webauthnJson.create(options);
    },
    async get(options) {
        return await webauthnJson.get(options);
    },
};

