window.crmApi = {
    request: function (url, options) {
        return fetch(url, Object.assign({
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        }, options || {}));
    }
};
