{{-- Team inbox copy of a new early access request: the columns of the platform list. Plain HTML so
     nothing a visitor types is read as Markdown; Blade escapes every value. --}}
<!doctype html>
<html lang="en">
<body style="margin:0;padding:24px;font-family:Arial,Helvetica,sans-serif;color:#1E293B;background:#FFFFFF;">
  <h1 style="margin:0 0 16px;font-size:20px;">New early access request</h1>
  <table role="presentation" style="border-collapse:collapse;font-size:15px;line-height:1.5;">
    @foreach ([
      'Received (UTC)' => $row->created_at?->copy()->utc()->format('Y-m-d H:i'),
      'School' => $row->school_name,
      'Contact' => $row->contact_name,
      'Role' => $row->contact_role,
      'Email' => $row->email,
      'Phone' => $row->phone,
      'Country' => $row->country,
      'Students' => $row->approx_students,
      'Account' => $existingAccount ? 'Existing user' : 'None',
    ] as $label => $value)
      <tr>
        <th scope="row" style="text-align:left;padding:4px 16px 4px 0;font-weight:600;vertical-align:top;">{{ $label }}</th>
        <td style="padding:4px 0;">{{ $value }}</td>
      </tr>
    @endforeach
  </table>
  <p style="margin:20px 0 0;"><a href="{{ $listUrl }}" style="color:#166534;">Open the early access list</a></p>
</body>
</html>
