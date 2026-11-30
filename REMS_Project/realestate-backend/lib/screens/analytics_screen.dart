import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';

class AnalyticsScreen extends StatefulWidget {
  final String token;
  final String tenantId;
  const AnalyticsScreen({super.key, required this.token, required this.tenantId});

  @override
  State<AnalyticsScreen> createState() => _AnalyticsScreenState();
}

class _AnalyticsScreenState extends State<AnalyticsScreen> {
  String dataset = 'payments';
  String metric = 'sum:amount';
  String interval = 'day';
  Map<String, dynamic>? reportData;
  bool isLoading = false;

  final Color primaryBlue = const Color(0xFF1E3A8A);
  final Color yellowAccent = const Color(0xFFFBBF24);

  Future<void> fetchAnalytics() async {
    setState(() => isLoading = true);
    final url = Uri.parse('http://acme.localhost:8000/api/analytics/custom?dataset=$dataset&metric=$metric&interval=$interval');
    
    try {
      final response = await http.get(
        url,
        headers: {
          'Accept': 'application/json',
          'Authorization': 'Bearer ${widget.token}',
          'X-Tenant': widget.tenantId,
        },
      );

      if (response.statusCode == 200) {
        setState(() {
          reportData = jsonDecode(response.body)['data'];
        });
      }
    } catch (e) {
      print("Error: $e");
    } finally {
      setState(() => isLoading = false);
    }
  }

  @override
  void initState() {
    super.initState();
    fetchAnalytics();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF3F4F6),
      appBar: AppBar(
        title: const Text('Analytics & Reports'),
        backgroundColor: primaryBlue,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            icon: const Icon(Icons.picture_as_pdf),
            onPressed: () async {
              final pdfUrl = 'http://acme.localhost:8000/api/analytics/custom/pdf?dataset=$dataset&metric=$metric&interval=$interval';
              if (await canLaunchUrl(Uri.parse(pdfUrl))) {
                await launchUrl(Uri.parse(pdfUrl), mode: LaunchMode.externalApplication);
              }
            },
          )
        ],
      ),
      body: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            color: Colors.white,
            child: Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    value: dataset,
                    decoration: const InputDecoration(labelText: 'Dataset', border: OutlineInputBorder()),
                    items: const [
                      DropdownMenuItem(value: 'payments', child: Text('Payments')),
                      DropdownMenuItem(value: 'leases', child: Text('Leases')),
                      DropdownMenuItem(value: 'properties', child: Text('Properties')),
                    ],
                    onChanged: (val) {
                      setState(() => dataset = val!);
                      fetchAnalytics();
                    },
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    value: metric,
                    decoration: const InputDecoration(labelText: 'Metric', border: OutlineInputBorder()),
                    items: const [
                      DropdownMenuItem(value: 'sum:amount', child: Text('Total Amount')),
                      DropdownMenuItem(value: 'count', child: Text('Record Count')),
                      DropdownMenuItem(value: 'avg:amount', child: Text('Average Amount')),
                    ],
                    onChanged: (val) {
                      setState(() => metric = val!);
                      fetchAnalytics();
                    },
                  ),
                ),
                const SizedBox(width: 16),
                ElevatedButton(
                  onPressed: fetchAnalytics,
                  style: ElevatedButton.styleFrom(backgroundColor: yellowAccent, foregroundColor: primaryBlue),
                  child: const Text('RUN'),
                )
              ],
            ),
          ),
          Expanded(
            child: isLoading
                ? const Center(child: CircularProgressIndicator())
                : reportData == null
                    ? const Center(child: Text('No data'))
                    : Padding(
                        padding: const EdgeInsets.all(16.0),
                        child: Column(
                          children: [
                            Row(
                              children: [
                                _summaryCard('Total Records', reportData!['record_count'].toString(), Icons.numbers),
                                const SizedBox(width: 16),
                                _summaryCard('Total Value', 'KES ${reportData!['total_value'].toStringAsFixed(2)}', Icons.money),
                              ],
                            ),
                            const SizedBox(height: 24),
                            Expanded(
                              child: Container(
                                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8)),
                                child: ListView.builder(
                                  itemCount: reportData!['series'].length,
                                  itemBuilder: (context, index) {
                                    final point = reportData!['series'][index];
                                    return ListTile(
                                      title: Text(point['date']),
                                      trailing: Text(
                                        point['value'].toStringAsFixed(2),
                                        style: TextStyle(fontWeight: FontWeight.bold, color: primaryBlue),
                                      ),
                                    );
                                  },
                                ),
                              ),
                            )
                          ],
                        ),
                      ),
          )
        ],
      ),
    );
  }

  Widget _summaryCard(String title, String value, IconData icon) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.all(24),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: Colors.grey.shade300),
        ),
        child: Row(
          children: [
            Icon(icon, size: 40, color: primaryBlue),
            const SizedBox(width: 16),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: TextStyle(color: Colors.grey.shade600)),
                const SizedBox(height: 8),
                Text(value, style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold, color: primaryBlue)),
              ],
            )
          ],
        ),
      ),
    );
  }
}
