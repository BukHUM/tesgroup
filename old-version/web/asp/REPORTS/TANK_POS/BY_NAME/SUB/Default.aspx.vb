Imports System.Data

Partial Class REPORTS_TANK_POS_BY_NAME_SUB_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Dim NAME As String = Request.QueryString("txt") & ""
            lblWHERE.Text = NAME
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim DT_GROUP As String = Request.QueryString("dt") & ""
        Dim GROUP_ID As String = Request.QueryString("id") & ""
        Dim ONSIZE As String = Request.QueryString("zn") & ""
        If DT_GROUP.Trim = "" Then Exit Sub
        If GROUP_ID.Trim = "" Then Exit Sub

        Dim FOUND As Byte = 0
        If DT_GROUP = "hos" Then FOUND += 1
        If DT_GROUP = "fac" Then FOUND += 1
        If DT_GROUP = "car" Then FOUND += 1
        If Val(GROUP_ID) > 0 Then FOUND += 1

        If FOUND = 2 Then
            Dim PATH As String = Server.MapPath(".") & "\SQL.txt"
            Dim SQL As String = Utilities.READFILE(PATH)
            If ONSIZE = "" Then
                SQL = SQL.Replace("--@where", "where a.dt_group = '" & DT_GROUP & "' and a.group_id =" & GROUP_ID)
            Else
                SQL = SQL.Replace("--@where", "where a.dt_group = '" & DT_GROUP & "' and a.group_id =" & GROUP_ID & " and a.onsite = '" & ONSIZE & "'")
            End If

            Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
            dt = Utilities.ADD_COLUMN_NO(dt)
            gv1.DataSource = dt
            gv1.DataBind()
        End If
    End Sub

End Class
