const { ApiService } = Shopware.Classes;

class SecIp2LocationApiStatusService extends ApiService {
    constructor(httpClient, loginService) {
        super(httpClient, loginService, '_action/sec-ip2location');
    }

    status() {
        return this.httpClient.get(`${this.getApiBasePath()}/api-status`, {
            headers: this.getBasicHeaders(),
        }).then((response) => ApiService.handleResponse(response));
    }

    reset() {
        return this.httpClient.post(`${this.getApiBasePath()}/api-status/reset`, {}, {
            headers: this.getBasicHeaders(),
        }).then((response) => ApiService.handleResponse(response));
    }
}

Shopware.Application.addServiceProvider('secIp2LocationApiStatus', (container) => {
    const init = Shopware.Application.getContainer('init');

    return new SecIp2LocationApiStatusService(init.httpClient, container.loginService);
});
