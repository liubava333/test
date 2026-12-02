
export default {
    namespaced: true,
    state: () => ({
        progress: 0,
        fileParsingStatus: 'idle',
        parseReportId: null,
        isLoading: false,
        parsedData: [],
        errorMessage: ''
    }),
    mutations: {

    }
}
