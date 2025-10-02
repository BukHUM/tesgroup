Imports System.Data

Partial Class REPORTS_EMP_RATE_EMP_RATE_SUB
    Inherits System.Web.UI.Page
    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        Dim strINTERNAL As String = Utilities.STR_INTERNAL
        If HttpContext.Current.Request.Url.ToString.IndexOf(strINTERNAL) = -1 And HttpContext.Current.Request.Url.ToString.IndexOf("localhost") = -1 Then
            'Session.Clear()
            'Response.Redirect(Utilities.STR_EXTERNAL)
        End If

        If Not IsPostBack Then
            Dim FDATE As String = Request.QueryString("f") & ""
            Dim TDATE As String = Request.QueryString("t") & ""
            Dim EMP_ID As String = Request.QueryString("e") & ""
            Dim ZONE As String = Request.QueryString("z") & ""

            'FDATE = Session("FDATE") & ""
            'TDATE = Session("TDATE") & ""
            'EMP_ID = Session("EMP_ID") & ""
            SEARCH_EMP_NAME()

            If FDATE.Trim = "" Then Exit Sub
            If TDATE.Trim = "" Then Exit Sub

            LOAD_DATA(FDATE, TDATE, EMP_ID, ZONE)
        End If
    End Sub

    Private Sub LOAD_DATA(FDATE As String, TDATE As String, EMP_ID As String, ZONE As String)
        Dim SQL As String = ""
        Dim SQL_DETAIL As String = ""
        Dim SQL_MAN_DAY As String = ""
        Dim PATH As String = ""

        PATH = Server.MapPath(".") & "\SQL_DETAIL.txt"
        SQL_DETAIL = Utilities.READFILE(PATH)
        SQL_DETAIL = SQL_DETAIL.Replace("@FDATE", FDATE)
        SQL_DETAIL = SQL_DETAIL.Replace("@TDATE", TDATE)
        SQL_DETAIL = SQL_DETAIL.Replace("--col_zone", ",h.zone_id,h.hospital_name")
        SQL_DETAIL = SQL_DETAIL.Replace("--join_zone", "left join tb_hospital h on a.hospital_id = h.id")

        Dim ISWHERE As Boolean = False
        If EMP_ID <> "" Then ISWHERE = True

        If ISWHERE Then
            SQL_DETAIL = SQL_DETAIL.Replace("--whereEMP", "where")
            SQL_DETAIL = SQL_DETAIL.Replace("@EMP_ID", EMP_ID)
            If ZONE <> "" Then SQL_DETAIL = SQL_DETAIL.Replace("--whereZONE", " and h.zone_id = '" & ZONE & "' ")
        Else
            If ZONE <> "" Then SQL_DETAIL = SQL_DETAIL.Replace("--whereZONE", " where h.zone_id = '" & ZONE & "' ")
        End If

        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL_DETAIL)
        dt = Utilities.ADD_COLUMN_NO(dt)
        gv1.DataSource = dt
        gv1.DataBind()
        If dt.Rows.Count > 0 Then
            For c = 0 To gv1.HeaderRow.Cells.Count - 1
                gv1.HeaderRow.Cells(c).Text = gv1.HeaderRow.Cells(c).Text.Replace("\n", "<br/>")
            Next
        End If

    End Sub

    Private Sub SEARCH_EMP_NAME()
        lblEMP.Text = ""
        Dim EMP_ID As String = Request.QueryString("e") & ""
        If EMP_ID = "" Then Exit Sub
        Dim SQL As String = "SELECT FULL_NAME as EMP_NAME FROM TB_USER WHERE ID = " & EMP_ID
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        If dt.Rows.Count > 0 Then lblEMP.Text = dt.Rows(0)("EMP_NAME") & ""
    End Sub
End Class
