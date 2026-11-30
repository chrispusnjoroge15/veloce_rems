import 'dart:io';
import 'package:dio/dio.dart';
import 'package:path_provider/path_provider.dart';
import '../models/analytics_report.dart';

class RemsAnalyticsApi {
  RemsAnalyticsApi({
    required this.baseUrl,
    required this.bearerToken,
    this.tenantId,
  }) : _dio = Dio(
          BaseOptions(
            baseUrl: baseUrl,
            connectTimeout: const Duration(seconds: 15),
            receiveTimeout: const Duration(seconds: 30),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $bearerToken',
              if (tenantId != null && tenantId.isNotEmpty) 'X-Tenant': tenantId,
            },
          ),
        );

  final String baseUrl;
  final String bearerToken;
  final String? tenantId;
  final Dio _dio;

  Future fetchCustomReport({
    String dataset = 'payments',
    String metric = 'count',
    String propertyId = 'all',
    String status = 'all',
    String interval = 'month',
    required String startDate,
    required String endDate,
  }) async {
    final response = await _dio.get(
      '/api/analytics/custom',
      queryParameters: {
        'dataset': dataset,
        'metric': metric,
        'property_id': propertyId,
        'status': status,
        'interval': interval,
        'start_date': startDate,
        'end_date': endDate,
      },
    );

    final rawBody = response.data;
    if (rawBody is Map) {
      return AnalyticsReport.fromResponseBody(rawBody);
    }
    return const AnalyticsReport(
      datasetLabel: 'Report',
      metricLabel: 'Metric',
      interval: 'month',
      startDate: '',
      endDate: '',
      recordCount: 0,
      totalValue: 0.0,
      series: [],
    );
  }

  Future downloadInvestorPdf({
    String dataset = 'payments',
    String metric = 'count',
    String propertyId = 'all',
    String status = 'all',
    String interval = 'month',
    required String startDate,
    required String endDate,
  }) async {
    final dir = await getApplicationDocumentsDirectory();
    final fileName =
        'rems-investor-report-${DateTime.now().millisecondsSinceEpoch}.pdf';
    final outFile = File('${dir.path}/$fileName');

    await _dio.download(
      '/api/analytics/custom/pdf',
      outFile.path,
      queryParameters: {
        'dataset': dataset,
        'metric': metric,
        'property_id': propertyId,
        'status': status,
        'interval': interval,
        'start_date': startDate,
        'end_date': endDate,
      },
      options: Options(
        headers: {
          'Accept': 'application/pdf',
        },
        responseType: ResponseType.bytes,
      ),
    );

    return outFile;
  }
}