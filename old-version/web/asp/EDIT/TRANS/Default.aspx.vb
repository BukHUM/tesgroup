
Partial Class EDIT_TRANS_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        Dim DOC As String = Val(Request.QueryString("doc") & "").ToString("000000000")
        Dim USERID As String = Val(Request.QueryString("uid") & "")
        If DOC = "000000000" Or USERID = "0" Then Exit Sub
        If IsNumeric(DOC) And IsNumeric(USERID) Then
            Session("TRANS_DOC") = Val(Val(DOC).ToString("000000000"))
            Session("TRANS_UID") = Val(USERID)
            Response.Redirect("TRANS.aspx")
        End If
    End Sub
End Class
