import api from "./api";

export const organisationService = {
    getAll: (params) => api.get("/organization", { params: { per_page: 100, ...params } }),
    getTree: (year) => api.get("/organization/tree", { params: year ? { year } : {} }),
    getStats: () => api.get("/organization/stats"),
    getYears: () => api.get("/organization/years"),
    getById: (id) => api.get(`/organization/${id}`),
};