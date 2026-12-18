package com.ilmangia.classemorta.data

data class Notice(
    val id: Long = 0,
    val code: String = "CF",
    val subject: String = "",
    val title: String = "",
    val description: String = "",
    val date: String = "",
    val isRead: Boolean = false,
    val hasAttachment: Boolean = false
)

// Called only after an explicit tap on the action shown for this notice.
internal suspend fun Notice.preparePreview(confirm: suspend (Notice) -> Result<Unit>): Result<Notice> {
    if (isRead) return Result.success(this)
    return confirm(this).map { copy(isRead = true) }
}
