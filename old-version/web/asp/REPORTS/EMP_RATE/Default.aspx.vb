Imports System.Data

Partial Class REPORTS_EMP_RATE_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        Dim strINTERNAL As String = Utilities.STR_INTERNAL
        If HttpContext.Current.Request.Url.ToString.IndexOf(strINTERNAL) = -1 And HttpContext.Current.Request.Url.ToString.IndexOf("localhost") = -1 Then
            'Session.Clear()
            'Response.Redirect(Utilities.STR_EXTERNAL)
        End If

        If Not IsPostBack Then
            Dim AUTH As String = Request.QueryString("a") & ""
            If AUTH = "" Then AUTH = Session("AUTH") & ""
            If CHECK_AUTH(AUTH) Then
                Dim FDATE As String = Request.QueryString("fd") & ""
                Dim TDATE As String = Request.QueryString("td") & ""
                Dim EMP_ID As String = Request.QueryString("dv") & ""
                Dim ZONE As String = Request.QueryString("zn") & ""
                If EMP_ID = "" Then
                    EMP_ID = Request.QueryString("wk") & ""
                End If
                Session("FDATE") = FDATE
                Session("TDATE") = TDATE
                Session("EMP_ID") = EMP_ID
                Session("ZONE") = ZONE
                Response.Redirect("EMP_RATE.aspx")
            Else
                'Response.Redirect(Utilities.STR_EXTERNAL)
            End If
        End If
        'http://localhost:54244/REPORTS/EMP_RATE/?f=2020-08-01&t=2020-09-09&a=24
    End Sub

    Private Function CHECK_AUTH(AUTH As String) As Boolean
        Dim RES As Boolean = False
        If AUTH.Trim <> "" Then
            Dim SQL As String = ""
            SQL = "SELECT USER_LEVEL FROM TB_USER WHERE INACTIVE = 0 AND ID = " & AUTH
            Dim dt As System.Data.DataTable = Utilities.CONNECTDATABASE(SQL)
            If dt.Rows.Count > 0 Then
                Dim USER_LEVEL As String = dt.Rows(0)("USER_LEVEL") & ""
                SQL = "SELECT DEP_ID FROM TB_DEPARTMENT WHERE INACTIVE IN (99)"
                Dim dtDEP As System.Data.DataTable = Utilities.CONNECTDATABASE(SQL)
                For i = 0 To dtDEP.Rows.Count - 1
                    If dtDEP.Rows(i)("DEP_ID") & "" = USER_LEVEL Then
                        RES = True
                        Exit For
                    End If
                Next
            End If
        End If
        Return RES
    End Function

End Class
