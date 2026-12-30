export interface UploadStatusPayload {
    status: string
    url?: string
}

export interface UploadResult {
    success: boolean
    message?: string
    newFiles?: string | string[] | UploadStatusPayload
}
