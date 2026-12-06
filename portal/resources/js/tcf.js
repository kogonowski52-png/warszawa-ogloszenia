const purposes = [1, 2, 3, 4, 7, 9, 10];
const googleVendor = 755;

export function eligibleTcf(data, cmpId, hasConsentString) {
    return data?.cmpStatus === 'loaded' && data.gdprApplies === true
        && ['tcloaded', 'useractioncomplete'].includes(data.eventStatus)
        && data.cmpId === cmpId && hasConsentString
        && data.purposeOneTreatment !== true && data.vendor?.consents?.[googleVendor] === true
        && purposes.every(id => data.purpose?.consents?.[id] === true
            && ![0, 2].includes(data.publisher?.restrictions?.[id]?.[googleVendor]));
}
